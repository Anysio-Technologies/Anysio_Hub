<?php

namespace App\Services;

use App\Models\Organisation;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Billing for every Anysio product: subscribe, invoice, take payment, renew.
 * The rules match what Anysio PMS did before billing moved here.
 */
class SubscriptionService
{
    /** Start (or switch) a person's subscription to a plan. Free plans are active at once. */
    public function subscribe(User $user, Plan $plan, ?string $accountRole = null, ?Organisation $organisation = null): Subscription
    {
        return DB::transaction(function () use ($user, $plan, $accountRole, $organisation) {
            $user->grantProduct($plan->product_id);

            $subscription = Subscription::where('product_id', $plan->product_id)
                ->where('user_id', $user->id)->lockForUpdate()->first()
                ?? new Subscription(['product_id' => $plan->product_id, 'user_id' => $user->id]);

            if ($subscription->exists && $subscription->grantsAccess() && $subscription->plan_id === $plan->id) {
                return $subscription;
            }

            $subscription->fill([
                'plan_id' => $plan->id,
                'account_role' => $accountRole ?? $subscription->account_role,
                'organisation_id' => $organisation?->id ?? $subscription->organisation_id,
            ]);

            if ($plan->isFree()) {
                [$start, $end] = $this->periodFrom(today(), $plan);
                $subscription->fill(['status' => Subscription::STATUS_ACTIVE, 'start_date' => $start, 'end_date' => $end]);
                $subscription->save();

                return $subscription;
            }

            // Paid plans start when the first invoice is paid.
            if (! $subscription->grantsAccess()) {
                $subscription->status = Subscription::STATUS_PENDING;
            }
            $subscription->save();
            $this->issueInvoice($subscription);

            return $subscription;
        });
    }

    /** One open invoice per subscription at a time, so a renewal is never billed twice. */
    public function issueInvoice(Subscription $subscription): ?SubscriptionInvoice
    {
        $plan = $subscription->plan;
        if (! $plan || $plan->isFree()) {
            return null;
        }

        return DB::transaction(function () use ($subscription, $plan) {
            Subscription::whereKey($subscription->id)->lockForUpdate()->first();
            $open = $subscription->invoices()->open()->latest()->first();
            if ($open) {
                return $open;
            }

            $amount = intdiv($plan->price * (100 - min(100, max(0, $subscription->discount_rate))), 100);
            $dueDate = $subscription->grantsAccess() && $subscription->end_date
                ? $subscription->end_date
                : today()->addDays(config('hub.invoice_due_days'));

            return $this->createWithNumber(fn (string $number) => $subscription->invoices()->create([
                'user_id' => $subscription->user_id,
                'invoice_no' => $number,
                'description' => sprintf('%s %s subscription (%s)', $subscription->product->name, $plan->name, $plan->price_mode),
                'period' => today()->startOfMonth(),
                'due_date' => $dueDate,
                'total_amount' => $amount,
                'amount_paid' => 0,
                'amount_balance' => $amount,
                'status' => $amount > 0 ? SubscriptionInvoice::STATUS_UNPAID : SubscriptionInvoice::STATUS_PAID,
                'paid_at' => $amount > 0 ? null : now(),
            ]));
        });
    }

    /** Issue renewal invoices near the end date, and pause subscriptions whose paid period is over. */
    public function processRenewal(Subscription $subscription): ?SubscriptionInvoice
    {
        return DB::transaction(function () use ($subscription) {
            $subscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if ($subscription->status !== Subscription::STATUS_ACTIVE || ! $subscription->end_date
                || ! $subscription->plan || $subscription->plan->isFree()) {
                return null;
            }

            $noticeStarts = $subscription->end_date->copy()->subDays(config('hub.renewal_notice_days'));
            if (today()->lt($noticeStarts)) {
                return null;
            }

            $invoice = $this->issueInvoice($subscription);
            if ($subscription->end_date->lte(today())) {
                $subscription->update(['status' => Subscription::STATUS_PENDING]);
            }

            return $invoice;
        });
    }

    /** The customer reports a bank transfer; a platform admin approves it later. */
    public function submitPayment(SubscriptionInvoice $invoice, User $payer, array $data): SubscriptionPayment
    {
        if (! $invoice->isOpen()) {
            throw ValidationException::withMessages(['invoice' => 'This invoice is already settled.']);
        }

        return $invoice->payments()->create([
            'user_id' => $payer->id,
            'amount' => $invoice->amount_balance,
            'method' => $data['method'] ?? 'bank_transfer',
            'reference' => $data['reference'] ?? null,
            'proof_path' => $data['proof_path'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'status' => SubscriptionPayment::STATUS_PENDING,
        ]);
    }

    public function approvePayment(SubscriptionPayment $payment, User $reviewer, ?int $amount = null): SubscriptionPayment
    {
        return DB::transaction(function () use ($payment, $reviewer, $amount) {
            $payment = SubscriptionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== SubscriptionPayment::STATUS_PENDING) {
                throw ValidationException::withMessages(['payment' => 'This payment was already reviewed.']);
            }
            $payment->update([
                'amount' => $amount ?? $payment->amount,
                'status' => SubscriptionPayment::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
            $this->applyPayment($payment->invoice, $payment->amount);

            return $payment;
        });
    }

    public function rejectPayment(SubscriptionPayment $payment, User $reviewer, string $reason): SubscriptionPayment
    {
        return DB::transaction(function () use ($payment, $reviewer, $reason) {
            $payment = SubscriptionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== SubscriptionPayment::STATUS_PENDING) {
                throw ValidationException::withMessages(['payment' => 'This payment was already reviewed.']);
            }
            $payment->update([
                'status' => SubscriptionPayment::STATUS_REJECTED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'remarks' => $reason,
            ]);

            return $payment;
        });
    }

    /** A platform admin records money received outside the billing page. */
    public function recordPayment(SubscriptionInvoice $invoice, User $reviewer, int $amount, string $method, ?string $reference): SubscriptionPayment
    {
        return DB::transaction(function () use ($invoice, $reviewer, $amount, $method, $reference) {
            $payment = $invoice->payments()->create([
                'user_id' => $invoice->user_id,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'status' => SubscriptionPayment::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
            $this->applyPayment($invoice, $amount);

            return $payment;
        });
    }

    public function voidInvoice(SubscriptionInvoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = SubscriptionInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->amount_paid > 0) {
                throw ValidationException::withMessages(['invoice' => 'An invoice with payments cannot be voided.']);
            }
            $invoice->update(['status' => SubscriptionInvoice::STATUS_VOID, 'amount_balance' => 0]);
        });
    }

    private function applyPayment(SubscriptionInvoice $invoice, int $amount): void
    {
        $invoice = SubscriptionInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
        if (! $invoice->isOpen()) {
            throw ValidationException::withMessages(['invoice' => 'This invoice is already settled.']);
        }
        if ($amount <= 0 || $amount > $invoice->amount_balance) {
            throw ValidationException::withMessages(['amount' => 'The amount must be more than 0 and not more than the balance.']);
        }

        $paid = $invoice->amount_paid + $amount;
        $balance = $invoice->total_amount - $paid;
        $invoice->update([
            'amount_paid' => $paid,
            'amount_balance' => $balance,
            'status' => $balance === 0 ? SubscriptionInvoice::STATUS_PAID : SubscriptionInvoice::STATUS_PARTIAL,
            'paid_at' => $balance === 0 ? now() : null,
        ]);

        if ($balance === 0) {
            $this->extend($invoice->subscription()->lockForUpdate()->first());
        }
    }

    /** A paid invoice adds one period: from the current end date while still active, otherwise from today. */
    private function extend(Subscription $subscription): void
    {
        $plan = $subscription->plan;
        $from = $subscription->grantsAccess() && $subscription->end_date ? $subscription->end_date : today();
        [$start, $end] = $plan ? $this->periodFrom($from, $plan) : [$from, null];

        $subscription->update([
            'status' => Subscription::STATUS_ACTIVE,
            'start_date' => $subscription->grantsAccess() ? ($subscription->start_date ?? $start) : $start,
            'end_date' => $end,
        ]);
    }

    /** @return array{0: ?CarbonInterface, 1: ?CarbonInterface} */
    private function periodFrom(CarbonInterface $from, Plan $plan): array
    {
        if ($plan->isCommissionBased()) {
            return [null, null];
        }

        $start = $from->copy();
        $end = $plan->price_mode === Plan::MODE_YEARLY ? $start->copy()->addYear() : $start->copy()->addMonth();

        return [$start, $end];
    }

    private function createWithNumber(callable $create): SubscriptionInvoice
    {
        $prefix = config('hub.invoice_prefix').'-'.now()->format('Ym').'-';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $last = SubscriptionInvoice::where('invoice_no', 'like', $prefix.'%')->max('invoice_no');
            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
            try {
                return DB::transaction(fn () => $create($prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT)));
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new \RuntimeException('Could not allocate an invoice number.');
    }
}
