<?php

namespace App\Console\Commands;

use App\Models\OrganisationMember;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3: copy accounts, companies, plans, subscriptions, subscription invoices and legal consents
 * from Anysio PMS into the hub, keeping every id. Safe to run again (rows are upserted by id).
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

        $this->summary($users->count(), $conflicts, $documents, $companies, $plans, $subscriptions, $invoices);

        if ($dryRun) {
            $this->warn('Dry run: nothing was written.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($productId, $users, $userMap, $documents, $companies, $plans, $subscriptions, $invoices) {
            $this->writeUsers($users, $userMap);
            $this->grantPmsAccess($productId, $userMap);
            $this->upsert('legal_documents', $documents['rows']);
            $this->upsert('legal_consents', $documents['consents'], ['user_id', 'legal_document_id']);
            $this->upsert('organisations', $companies['rows']);
            $this->upsert('organisation_user', $companies['members'], ['organisation_id', 'user_id']);
            $this->upsert('plans', $plans->all());
            $this->upsert('subscriptions', $subscriptions->all());
            $this->upsert('subscription_invoices', $invoices->all());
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
            'paid_at' => $i->status === 'paid' ? $i->updated_at : null,
            'created_at' => $i->created_at,
            'updated_at' => $i->updated_at,
        ])->values();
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

    private function summary(int $users, int $conflicts, array $documents, array $companies, Collection $plans, Collection $subscriptions, Collection $invoices): void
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
        ]);

        $skipped = $this->pms->table('users')->whereNull('deleted_at')->count() - $users;
        $this->line("Not copied: {$skipped} PMS record(s) without their own login (tenants and owners who never activated, or placeholder emails). They stay in PMS and can be invited later.");
    }
}
