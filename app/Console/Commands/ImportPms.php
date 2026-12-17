<?php

namespace App\Console\Commands;

use App\Enums\PaymentMethod;
use App\Models\OrganisationMember;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Phase 3: copy accounts, companies, plans, subscriptions, subscription invoices, their payments and
 * legal consents from Anysio PMS into the hub, keeping every id. Safe to run again: rows are upserted by
 * id, and billing the hub has moved on since (a renewal, a paid invoice, a reviewed payment) is kept.
 *
 * Settled PMS payments become approved hub payments. Receipts still waiting in PMS become pending hub
 * payments for a platform admin to review; their files are copied from PMS_STORAGE_PATH when it is set.
 *
 * Writes nothing to PMS except users.hub_user_id (skip with --no-link). PMS data is never deleted.
 */
class ImportPms extends Command
{
    protected $signature = 'hub:import-pms
        {--dry-run : Show what would be copied without writing anything}
        {--no-link : Do not write users.hub_user_id back to the PMS database}';

    protected $description = 'Copy Anysio PMS accounts, companies and subscription billing into the hub (same ids)';

    /** PMS users who sign in themselves; tenants and owners only once they activated their login. */
    private const LOGIN_ROLES = ['admin', 'agentAdmin', 'ownerAdmin', 'staff'];

    private const ACCOUNT_HOLDER_ROLES = ['admin', 'agentAdmin', 'ownerAdmin'];

    /** Addresses PMS generates for people without an email; they never get a hub account. */
    private const PLACEHOLDER_EMAILS = ['%@anysio.local', '%@example.com'];

    private Connection $pms;

    public function handle(): int
    {
        $this->pms = DB::connection('pms');
        $dryRun = (bool) $this->option('dry-run');

        $productId = DB::table('products')->where('key', 'pms')->value('id');
        if (! $productId) {
            $this->error('Run `php artisan db:seed` first so the PMS product exists.');

            return self::FAILURE;
        }

        $users = $this->loginUsers();
        [$userMap, $conflicts] = $this->mapUsers($users);

        $documents = $this->legalDocuments($users, $userMap);
        $companies = $this->companies($userMap);
        $plans = $this->plans($productId);
        $subscriptions = $this->subscriptions($productId, $userMap, $plans->pluck('id')->all(), $companies['members']);
        $invoices = $this->invoices($subscriptions);
        $subscriptions = $this->keepHubProgress('subscriptions', $subscriptions);
        $invoices = $this->keepHubProgress('subscription_invoices', $invoices);
        $payments = $this->payments($invoices['all'], $invoices['write'], $userMap);

        $this->summary($users->count(), $conflicts, $documents, $companies, $plans, $subscriptions['write'], $invoices['write'], $payments);

        if ($dryRun) {
            $this->warn('Dry run: nothing was written.');

            return self::SUCCESS;
        }

        $this->copyReceiptFiles($payments);

        DB::transaction(function () use ($productId, $users, $userMap, $documents, $companies, $plans, $subscriptions, $invoices, $payments) {
            $this->writeUsers($users, $userMap);
            $this->grantPmsAccess($productId, $userMap);
            $this->upsert('legal_documents', $documents['rows']);
            $this->upsert('legal_consents', $documents['consents'], ['user_id', 'legal_document_id']);
            $this->upsert('organisations', $companies['rows']);
            $this->upsert('organisation_user', $companies['members'], ['organisation_id', 'user_id']);
            $this->upsert('plans', $plans->all());
            $this->upsert('subscriptions', $subscriptions['write']->all());
            $this->upsert('subscription_invoices', $invoices['write']->all());
            // Inserted once: a payment the hub has since reviewed is never put back to pending.
            foreach (array_chunk($payments['rows'], 500) as $chunk) {
                DB::table('subscription_payments')->insertOrIgnore($chunk);
            }
            // Payments copied before the hub kept a payment date get it now; nothing else changes.
            foreach ($payments['rows'] as $row) {
                if ($row['payment_date']) {
                    DB::table('subscription_payments')->where('id', $row['id'])->whereNull('payment_date')->update(['payment_date' => $row['payment_date']]);
                }
            }
        });
        $this->info('Copied into the hub.');

        if (! $this->option('no-link')) {
            $this->linkPmsUsers($userMap);
        }

        return self::SUCCESS;
    }

    private function loginUsers(): Collection
    {
        return $this->pms->table('users')
            ->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereIn('role', self::LOGIN_ROLES)->orWhereNotNull('agreed_at'))
            ->where(function ($q) {
                foreach (self::PLACEHOLDER_EMAILS as $pattern) {
                    $q->where('email', 'not like', $pattern);
                }
            })
            ->orderBy('created_at')
            ->get();
    }

    /**
     * PMS id => hub id. Normally the same id; if the email already has a hub account (for example
     * someone registered on the hub first), that account is linked instead of duplicated.
     *
     * @return array{0: array<string, string>, 1: int}
     */
    /** Everyone copied from PMS may open PMS from the hub. */
    private function grantPmsAccess(string $productId, array $userMap): void
    {
        $now = now();
        $rows = collect(array_unique(array_values($userMap)))
            ->map(fn (string $userId) => ['product_id' => $productId, 'user_id' => $userId, 'created_at' => $now, 'updated_at' => $now]);
        foreach ($rows->chunk(500) as $chunk) {
            DB::table('product_user')->insertOrIgnore($chunk->values()->all());
        }
    }

    private function mapUsers(Collection $users): array
    {
        $existing = DB::table('users')->whereIn(DB::raw('lower(email)'), $users->map(fn ($u) => mb_strtolower($u->email))->all())
            ->pluck('id', DB::raw('lower(email)'));
        $map = [];
        $conflicts = 0;
        foreach ($users as $user) {
            $hubId = $existing[mb_strtolower($user->email)] ?? $user->id;
            $conflicts += $hubId !== $user->id ? 1 : 0;
            $map[$user->id] = $hubId;
        }

        return [$map, $conflicts];
    }

    private function writeUsers(Collection $users, array $userMap): void
    {
        $rows = $users->filter(fn ($u) => $userMap[$u->id] === $u->id)->map(fn ($u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => mb_strtolower($u->email),
            'email_verified_at' => $u->email_verified_at,
            'passkey_prompted_at' => $u->passkey_prompted_at ?? null,
            // Same bcrypt hashes, so everyone keeps their current password.
            'password' => $u->password,
            'status' => $u->status === 'active' || $u->status === null ? 'active' : 'inactive',
            'is_platform_admin' => $u->role === 'admin',
            'remember_token' => null,
            'created_at' => $u->created_at,
            'updated_at' => $u->updated_at,
        ])->values()->all();

        $this->upsert('users', $rows);
    }

    private function legalDocuments(Collection $users, array $userMap): array
    {
        $rows = $this->pms->table('document_templates')
            ->whereIn('category', ['tos', 'privacy'])->whereNull('deleted_at')->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'type' => $d->category === 'tos' ? 'terms' : 'privacy',
                'title' => $d->title,
                'body' => $d->html_template,
                'published_at' => $d->status === 'active' ? $d->created_at : null,
                'created_at' => $d->created_at,
                'updated_at' => $d->updated_at,
            ]);
        $ids = $rows->pluck('id')->flip();

        $consents = collect();
        if ($this->pms->getSchemaBuilder()->hasColumn('users', 'tos_id')) {
            foreach ($users as $user) {
                foreach (['tos_id', 'privacy_id'] as $column) {
                    if ($user->{$column} && isset($ids[$user->{$column}]) && $user->agreed_at) {
                        $consents->push([
                            'id' => (string) \Illuminate\Support\Str::ulid(),
                            'user_id' => $userMap[$user->id],
                            'legal_document_id' => $user->{$column},
                            'agreed_at' => $user->agreed_at,
                            'ip_address' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }

        return ['rows' => $rows->all(), 'consents' => $consents->all()];
    }

    private function companies(array $userMap): array
    {
        $links = $this->pms->table('company_user')->whereIn('user_id', array_keys($userMap))->get();
        $holders = $this->pms->table('users')->whereIn('id', $links->pluck('user_id'))->pluck('role', 'id');

        $rows = $this->pms->table('companies')->whereIn('id', $links->pluck('company_id')->unique())->get()
            ->map(fn ($c) => [
                'id' => $c->id, 'name' => $c->name, 'logo_path' => $c->logo_path,
                'ssm_old_number' => $c->ssm_old_number, 'ssm_new_number' => $c->ssm_new_number,
                'ssm_cert_path' => $c->ssm_cert_path ?? null, 'address' => $c->address,
                'phone' => $c->phone, 'email' => $c->email,
                'created_at' => $c->created_at, 'updated_at' => $c->updated_at,
            ]);

        $members = $links->map(fn ($l) => [
            'id' => $l->id,
            'organisation_id' => $l->company_id,
            'user_id' => $userMap[$l->user_id],
            'role' => in_array($holders[$l->user_id] ?? null, self::ACCOUNT_HOLDER_ROLES, true)
                ? OrganisationMember::ROLE_OWNER : OrganisationMember::ROLE_MEMBER,
            'created_at' => $l->created_at, 'updated_at' => $l->updated_at,
        ]);

        return ['rows' => $rows->all(), 'members' => $members->all()];
    }

    private function plans(string $productId): Collection
    {
        return $this->pms->table('ref_code_packages')->get()->map(fn ($p) => [
            'id' => $p->id,
            'product_id' => $productId,
            'ref_code' => $p->ref_code,
            'name' => $p->name,
            'price_mode' => strtolower($p->price_mode) === 'yearly' ? 'yearly' : 'monthly',
            'price' => max(0, (int) $p->price),
            'commission_rate' => max(0, (int) $p->commission_rate),
            'limits' => json_encode([
                'base_lease' => (int) $p->base_lease,
                'max_lease_limit' => (int) $p->max_lease_limit,
                'extra_lease_price' => (int) $p->extra_lease_price,
            ]),
            'status' => $p->status === 'active' ? 'active' : 'inactive',
            'created_at' => $p->created_at,
            'updated_at' => $p->updated_at,
        ]);
    }

    private function subscriptions(string $productId, array $userMap, array $planIds, array $members): Collection
    {
        // Keyed by hub user id, like the members list.
        $organisationOf = collect($members)->where('role', OrganisationMember::ROLE_OWNER)->pluck('organisation_id', 'user_id');

        return $this->pms->table('user_management')
            ->whereNull('deleted_at')
            ->whereIn('role', ['agentAdmin', 'ownerAdmin'])
            ->whereIn('user_id', array_keys($userMap))
            ->orderBy('created_at')->get()
            ->unique('user_id') // one subscription per person and product
            ->map(fn ($m) => [
                'id' => $m->id,
                'product_id' => $productId,
                'plan_id' => in_array($m->package_id, $planIds, true) ? $m->package_id : null,
                'user_id' => $userMap[$m->user_id],
                'organisation_id' => $organisationOf[$userMap[$m->user_id]] ?? null,
                'account_role' => $m->role,
                'status' => match ($m->subscription_status) {
                    'active' => 'active',
                    'pending' => 'pending',
                    default => 'cancelled',
                },
                'start_date' => $m->start_date ? Carbon::parse($m->start_date)->toDateString() : null,
                'end_date' => $m->end_date ? Carbon::parse($m->end_date)->toDateString() : null,
                'discount_rate' => max(0, min(100, (int) $m->discount_rate)),
                'extra_quantity' => max(0, (int) $m->extra_lease),
                'features' => json_encode(! empty($m->smart_scan) ? ['smart_scan'] : []),
                'created_at' => $m->created_at,
                'updated_at' => $m->updated_at,
            ])->values();
    }

    private function invoices(Collection $subscriptions): Collection
    {
        $bySubscription = $subscriptions->keyBy('id');
        $invoices = $this->pms->table('invoices')
            ->where('context', 'subscription')->whereNull('deleted_at')
            ->whereIn('billable_id', $bySubscription->keys())->get();
        $paidOn = $this->pmsHas('transactions')
            ? $this->pms->table('transactions')->whereIn('invoice_id', $invoices->pluck('id'))->whereNull('deleted_at')
                ->selectRaw('invoice_id, max(payment_date) as paid_on')->groupBy('invoice_id')->pluck('paid_on', 'invoice_id')
            : collect();
        $descriptions = $this->pms->table('invoice_items')->whereIn('invoice_id', $invoices->pluck('id'))
            ->orderBy('created_at')->get()->groupBy('invoice_id')->map(fn ($items) => $items->first()->description);

        return $invoices->map(fn ($i) => [
            'id' => $i->id,
            'subscription_id' => $i->billable_id,
            'user_id' => $bySubscription[$i->billable_id]['user_id'],
            'invoice_no' => $i->invoice_no,
            'description' => $descriptions[$i->id] ?? 'Anysio PMS subscription',
            'period' => $i->period,
            'due_date' => $i->due_date,
            'total_amount' => (int) $i->total_amount,
            'amount_paid' => (int) $i->amount_paid,
            'amount_balance' => (int) $i->amount_balance,
            'status' => match ($i->status) {
                'paid' => 'paid',
                'partial' => 'partial',
                'void', 'cancelled' => 'void',
                default => 'unpaid',
            },
            'paid_at' => $i->status === 'paid' ? ($paidOn[$i->id] ?? $i->updated_at) : null,
            'created_at' => $i->created_at,
            'updated_at' => $i->updated_at,
        ])->values();
    }

    /**
     * Settled PMS payments (transactions) become approved hub payments, so a paid invoice shows how it
     * was paid. Receipts still waiting for review in PMS become pending hub payments.
     *
     * @return array{rows: array<int, array>, files: array<string, string>, approved: int, pending: int, missing: int}
     */
    private function payments(Collection $invoices, Collection $writable, array $userMap): array
    {
        $result = ['rows' => [], 'files' => [], 'approved' => 0, 'pending' => 0, 'missing' => 0];
        $byId = $invoices->keyBy('id');

        if ($this->pmsHas('transactions')) {
            $settled = $this->pms->table('transactions')->whereIn('invoice_id', $byId->keys())
                ->whereNull('deleted_at')->where('amount_applied', '>', 0)->orderBy('created_at')->get();
            foreach ($settled as $t) {
                $result['rows'][] = [
                    'id' => $t->id,
                    'subscription_invoice_id' => $t->invoice_id,
                    'user_id' => $byId[$t->invoice_id]['user_id'],
                    'amount' => (int) $t->amount_applied,
                    'method' => $t->payment_method ?: PaymentMethod::BANK_TRANSFER->value,
                    'reference' => $t->transaction_ref ?: $t->receipt_no,
                    'payment_date' => $t->payment_date ? Carbon::parse($t->payment_date)->toDateString() : null,
                    'proof_path' => null,
                    'status' => 'approved',
                    'reviewed_by' => $userMap[$t->approved_by] ?? null,
                    'reviewed_at' => Carbon::parse($t->payment_date)->startOfDay(),
                    'remarks' => trim('Paid in Anysio PMS'.($t->receipt_no ? ", receipt {$t->receipt_no}" : '').'. '.($t->remarks ?? '')),
                    'created_at' => $t->created_at,
                    'updated_at' => $t->updated_at,
                ];
                $result['approved']++;
            }
        }

        if ($this->pmsHas('payments')) {
            // Only invoices still open in PMS and not settled on the hub since.
            $open = $writable->whereIn('status', ['unpaid', 'partial'])->where('amount_balance', '>', 0)->keyBy('id');
            $waiting = $this->pms->table('payments')->whereIn('invoice_id', $open->keys())
                ->where('status', 'pending')->orderBy('created_at')->get()
                ->unique('invoice_id'); // one receipt to review per invoice, like the hub
            $storage = config('hub.pms_storage_path');
            foreach ($waiting as $p) {
                $source = $storage ? rtrim($storage, '/\\').'/'.ltrim($p->receipt_path, '/') : null;
                $proof = null;
                if ($source && is_file($source)) {
                    $proof = 'payment-proofs/'.$p->invoice_id.'/pms-'.basename($p->receipt_path);
                    $result['files'][$proof] = $source;
                } else {
                    $result['missing']++;
                }
                $result['rows'][] = [
                    'id' => $p->id,
                    'subscription_invoice_id' => $p->invoice_id,
                    'user_id' => $userMap[$p->submitted_by] ?? $open[$p->invoice_id]['user_id'],
                    'amount' => (int) $open[$p->invoice_id]['amount_balance'],
                    'method' => PaymentMethod::BANK_TRANSFER->value,
                    'reference' => $p->transaction_ref,
                    'payment_date' => null,
                    'proof_path' => $proof,
                    'status' => 'pending',
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'remarks' => $proof ? 'Receipt uploaded in Anysio PMS.' : "Receipt uploaded in Anysio PMS; the file is still there: {$p->receipt_path}",
                    'created_at' => $p->created_at,
                    'updated_at' => $p->updated_at,
                ];
                $result['pending']++;
            }
        }

        return $result;
    }

    /** Copies receipt files before the rows that point to them are written. */
    private function copyReceiptFiles(array $payments): void
    {
        foreach ($payments['files'] as $path => $source) {
            if (! Storage::disk('local')->exists($path)) {
                Storage::disk('local')->put($path, file_get_contents($source));
            }
        }
    }

    /**
     * Rows the hub has already moved past are not overwritten with older PMS data: a subscription the hub
     * renewed (later end date) or an invoice the hub settled (more paid, or paid/void).
     *
     * @return array{all: Collection, write: Collection}
     */
    private function keepHubProgress(string $table, Collection $rows): array
    {
        $hub = DB::table($table)->whereIn('id', $rows->pluck('id'))->get()->keyBy('id');

        return ['all' => $rows, 'write' => $rows->reject(function (array $row) use ($hub, $table) {
            $current = $hub[$row['id']] ?? null;
            if (! $current) {
                return false;
            }
            if ($table === 'subscriptions') {
                return $current->end_date && (! $row['end_date'] || $current->end_date > $row['end_date']);
            }

            return in_array($current->status, ['paid', 'void'], true) && $current->status !== $row['status']
                || (int) $current->amount_paid > $row['amount_paid'];
        })->values()];
    }

    private function pmsHas(string $table): bool
    {
        return Schema::connection('pms')->hasTable($table);
    }

    private function upsert(string $table, array $rows, array $uniqueBy = ['id']): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            if ($chunk !== []) {
                DB::table($table)->upsert($chunk, $uniqueBy, array_diff(array_keys($chunk[0]), ['id', 'created_at']));
            }
        }
    }

    private function linkPmsUsers(array $userMap): void
    {
        if (! Schema::connection('pms')->hasColumn('users', 'hub_user_id')) {
            $this->warn('PMS users.hub_user_id is missing. Run the PMS migrations, then run this command again to link accounts.');

            return;
        }

        foreach (array_chunk($userMap, 500, true) as $chunk) {
            foreach ($chunk as $pmsId => $hubId) {
                $this->pms->table('users')->where('id', $pmsId)->update(['hub_user_id' => $hubId]);
            }
        }
        $this->info('Linked '.count($userMap).' PMS account(s) to the hub.');
    }

    private function summary(int $users, int $conflicts, array $documents, array $companies, Collection $plans, Collection $subscriptions, Collection $invoices, array $payments): void
    {
        $this->table(['What', 'Rows'], [
            ['Accounts that sign in', $users],
            ['  of which linked to an existing hub account (same email)', $conflicts],
            ['Terms / privacy documents', count($documents['rows'])],
            ['Consents', count($documents['consents'])],
            ['Companies', count($companies['rows'])],
            ['Company members', count($companies['members'])],
            ['Plans (ref code packages)', $plans->count()],
            ['Subscriptions', $subscriptions->count()],
            ['Subscription invoices', $invoices->count()],
            ['Payments already settled in PMS', $payments['approved']],
            ['Receipts waiting for review', $payments['pending']],
        ]);
        if ($payments['missing'] > 0) {
            $this->warn("{$payments['missing']} waiting receipt file(s) were not copied: set PMS_STORAGE_PATH to the PMS storage/app/private folder and run again, or check them in PMS.");
        }

        $skipped = $this->pms->table('users')->whereNull('deleted_at')->count() - $users;
        $this->line("Not copied: {$skipped} PMS record(s) without their own login (tenants and owners who never activated, or placeholder emails). They stay in PMS and can be invited later.");
    }
}
