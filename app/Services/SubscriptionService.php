<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Organisation;
use App\Models\Plan;
use App\Models\PlanCode;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\Money;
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
    public const DEMO_USED_MESSAGE = 'The demo package can only be used once. Please choose another package.';

    public function __construct(private readonly TrialGuard $trials) {}

    /**
     * Start (or switch) a person's subscription to a plan. Free plans are active at once; a plan with
     * free trial days starts in its trial (once per person and product); other paid plans wait for
     * their first invoice to be paid.
     *
     * @param  array{reference?: ?string, label?: ?string, country?: ?string, plan_code?: ?PlanCode}  $options
     *     reference: what it is for inside the product (an Anysio Web site id), so a person can have one
     *     subscription per website; label: its name for people; country: decides the price (defaults to
     *     the account's country); plan_code: the issued code used, which may change price and trial.
     */
    public function subscribe(User $user, Plan $plan, ?string $accountRole = null, ?Organisation $organisation = null, array $options = []): Subscription
    {
        return DB::transaction(function () use ($user, $plan, $accountRole, $organisation, $options) {
            $user->grantProduct($plan->product_id);
            $reference = (string) ($options['reference'] ?? '');
            $code = $options['plan_code'] ?? null;

            $subscription = Subscription::where('product_id', $plan->product_id)
                ->where('user_id', $user->id)->where('reference', $reference)->lockForUpdate()->first()
                ?? new Subscription(['product_id' => $plan->product_id, 'user_id' => $user->id, 'reference' => $reference]);

            if ($subscription->exists && $subscription->grantsAccess() && $subscription->plan_id === $plan->id) {
                return $subscription;
            }

            if ($plan->isDemo() && $subscription->exists) {
                throw ValidationException::withMessages(['plan' => self::DEMO_USED_MESSAGE]);
            }

            $country = $options['country'] ?? $user->country;
            ['currency' => $currency, 'amount' => $amount] = $plan->priceFor($country);
            $subscription->fill([
                'plan_id' => $plan->id,
                'plan_code_id' => $code?->id ?? $subscription->plan_code_id,
                'label' => $options['label'] ?? $subscription->label,
                'country' => $country,
                'currency' => $currency,
                // Locked when the plan has country prices or the code sets one; PMS plans keep following the plan.
                'price' => $code?->price ?? ($plan->prices()->exists() ? $amount : null),
                'discount_rate' => $code?->discount_rate ?? $subscription->discount_rate ?? 0,
                'account_role' => $accountRole ?? $subscription->account_role,
                'organisation_id' => $organisation?->id ?? $subscription->organisation_id,
            ]);

            if ($plan->isFree()) {
                [$start, $end] = $this->periodFrom(today(), $plan);
                $subscription->fill(['status' => Subscription::STATUS_ACTIVE, 'start_date' => $start, 'end_date' => $end]);
                $subscription->save();

                return $subscription;
            }

            $trialDays = $code?->trial_days ?? $plan->trial_days;
            if ($trialDays > 0 && ! $subscription->grantsAccess() && ! $this->hadTrial($user, $plan->product_id)) {
                $trialEnds = today()->addDays($trialDays);
                $subscription->fill([
                    'status' => Subscription::STATUS_TRIALING, 'start_date' => today(),
                    'end_date' => $trialEnds, 'trial_ends_at' => $trialEnds,
                ]);
                $subscription->save();
                $this->trials->rememberMailbox($subscription);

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

    /** Opened by Anysio for a customer (a website made for them) with the free trial not started: nothing runs out yet. */
    public function canStartTrial(Subscription $subscription): bool
    {
        return $subscription->isTrialing() && $subscription->end_date === null
            && $subscription->trial_ends_at === null && $this->trialDays($subscription) > 0;
    }

    /** The admin hands it over: the free trial runs from today. */
    public function startTrial(Subscription $subscription): Subscription
    {
        return DB::transaction(function () use ($subscription) {
            $subscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if (! $this->canStartTrial($subscription)) {
                throw ValidationException::withMessages(['trial' => 'The free trial of this subscription has already started, or its plan has none.']);
            }
            if ($this->hadTrial($subscription->user, $subscription->product_id)) {
                throw ValidationException::withMessages(['trial' => 'This customer already had a free trial for this product.']);
            }

            $trialEnds = today()->addDays($this->trialDays($subscription));
            $subscription->update(['start_date' => today(), 'end_date' => $trialEnds, 'trial_ends_at' => $trialEnds]);
            $this->trials->rememberMailbox($subscription);

            return $subscription;
        });
    }

    private function trialDays(Subscription $subscription): int
    {
        return (int) ($subscription->planCode?->trial_days ?? $subscription->plan?->trial_days ?? 0);
    }

    /** One free trial per person and product, however many websites, codes or accounts on the same mailbox they add. */
    public function hadTrial(User $user, string $productId): bool
    {
        return Subscription::where('product_id', $productId)->where('user_id', $user->id)->whereNotNull('trial_ends_at')->exists()
            || $this->trials->mailboxHadTrial($user, $productId);
    }

    /** Plans a customer may pick for themselves: active and not the one-time demo. */
    public function choosablePlans(int|string $productId): \Illuminate\Support\Collection
    {
        return Plan::where('product_id', $productId)->where('status', 'active')
            ->orderBy('price')->get()->reject(fn (Plan $plan) => $plan->isDemo())->values();
    }

    /**
     * A demo customer picks their paid plan (when the demo ends, or earlier). Paid customers change
     * plans through the Anysio team, so their billing is untouched by this.
     */
    public function canChoosePlan(?Subscription $subscription): bool
    {
        return $subscription !== null && (bool) $subscription->plan?->isDemo()
            && ! $subscription->invoices()->open()->exists();
    }

    /** Switch a demo customer to the plan they chose. A paid plan issues its first invoice as usual. */
    public function choosePlan(Subscription $subscription, Plan $plan): Subscription
    {
        if (! $this->canChoosePlan($subscription)) {
            throw ValidationException::withMessages(['plan_id' => 'Your plan can only be changed by the Anysio team.']);
        }
        if ($plan->product_id !== $subscription->product_id || ! $this->choosablePlans($plan->product_id)->contains('id', $plan->id)) {
            throw ValidationException::withMessages(['plan_id' => 'Please choose one of the packages shown.']);
        }

        return $this->subscribe($subscription->user, $plan);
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

            $amount = intdiv($subscription->periodPrice() * (100 - min(100, max(0, $subscription->discount_rate))), 100);
            $dueDate = $subscription->grantsAccess() && $subscription->end_date
                ? $subscription->end_date
                : today()->addDays(config('hub.invoice_due_days'));

            return $this->createWithNumber(fn (string $number) => $subscription->invoices()->create([
                'user_id' => $subscription->user_id,
                'currency' => $subscription->currency ?: Money::DEFAULT_CURRENCY,
                'invoice_no' => $number,
                'description' => sprintf('%s %s subscription (%s)', $subscription->product->name, $plan->name, $plan->price_mode)
                    .($subscription->label ? ' for '.$subscription->label : ''),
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

    /** The customer pays before the free trial ends: the first invoice now instead of near the end date. */
    public function issueEarlyInvoice(Subscription $subscription): SubscriptionInvoice
    {
        $invoice = $subscription->isTrialing()
            ? $this->issueInvoice($subscription)
            : $subscription->invoices()->open()->latest()->first();
        if (! $invoice) {
            throw ValidationException::withMessages(['subscription' => 'There is nothing to pay for this subscription now.']);
        }

        return $invoice;
    }

    /** Issue renewal invoices near the end date, and pause subscriptions whose paid period is over. */
    public function processRenewal(Subscription $subscription): ?SubscriptionInvoice
    {
        return DB::transaction(function () use ($subscription) {
            $subscription = Subscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            if (! in_array($subscription->status, Subscription::ACCESS_STATUSES, true) || ! $subscription->end_date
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

        $payment = new SubscriptionPayment([
            'user_id' => $payer->id,
            'amount' => $invoice->amount_balance,
            'method' => $data['method'] ?? PaymentMethod::BANK_TRANSFER->value,
            'reference' => $data['reference'] ?? null,
            'proof_path' => $data['proof_path'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'status' => SubscriptionPayment::STATUS_PENDING,
        ]);
        // A product sends its own id, so a retried upload is recognised instead of counted twice.
        if (! empty($data['id'])) {
            $payment->id = $data['id'];
        }

        return $invoice->payments()->save($payment);
    }

    /**
     * Approves a receipt sent by the customer. $details are what the admin checked in
     * Record Payment: method, reference, payment_date and remarks.
     */
    public function approvePayment(SubscriptionPayment $payment, User $reviewer, ?int $amount = null, array $details = []): SubscriptionPayment
    {
        return DB::transaction(function () use ($payment, $reviewer, $amount, $details) {
            $payment = SubscriptionPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== SubscriptionPayment::STATUS_PENDING) {
                throw ValidationException::withMessages(['payment' => 'This payment was already reviewed.']);
            }
            $payment->update(array_filter([
                'method' => $details['method'] ?? null,
                'reference' => $details['reference'] ?? null,
                'payment_date' => $details['payment_date'] ?? null,
                'remarks' => $details['remarks'] ?? null,
            ], fn ($value) => $value !== null && $value !== '') + [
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
    public function recordPayment(SubscriptionInvoice $invoice, User $reviewer, int $amount, string $method, ?string $reference, ?string $paymentDate = null, ?string $remarks = null): SubscriptionPayment
    {
        return DB::transaction(function () use ($invoice, $reviewer, $amount, $method, $reference, $paymentDate, $remarks) {
            $payment = $invoice->payments()->create([
                'user_id' => $invoice->user_id,
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'payment_date' => $paymentDate ?? today()->toDateString(),
                'remarks' => $remarks,
                'status' => SubscriptionPayment::STATUS_APPROVED,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
            ]);
            $this->applyPayment($invoice, $amount);

            return $payment;
        });
    }

    /**
     * Voids an invoice, paid or not, as Anysio PMS does. Money already received stays
     * recorded with its receipt and the subscription period is not changed: the hub has
     * no wallet, so any refund or shorter period is arranged by the admin. A receipt still
     * waiting for review is rejected, so the customer can see why.
     */
    public function voidInvoice(SubscriptionInvoice $invoice, User $reviewer, string $reason): void
    {
        DB::transaction(function () use ($invoice, $reviewer, $reason) {
            $invoice = SubscriptionInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($invoice->status === SubscriptionInvoice::STATUS_VOID) {
                throw ValidationException::withMessages(['invoice' => 'This invoice is already void.']);
            }
            $reason = trim($reason);
            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => 'Enter a reason for voiding the invoice.']);
            }
            $invoice->payments()->where('status', SubscriptionPayment::STATUS_PENDING)->get()
                ->each(fn (SubscriptionPayment $payment) => $payment->update([
                    'status' => SubscriptionPayment::STATUS_REJECTED, 'reviewed_by' => $reviewer->id,
                    'reviewed_at' => now(), 'remarks' => 'Invoice voided: '.$reason,
                ]));
            $invoice->update([
                'status' => SubscriptionInvoice::STATUS_VOID,
                'amount_balance' => 0,
                'remarks' => trim(($invoice->remarks ?? '').' [VOIDED '.now()->format('d/m/Y H:i').'] '.$reason),
            ]);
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

    /** A paid invoice adds one period: from the current end date while still active, otherwise (or after a refused trial) from today. */
    private function extend(Subscription $subscription): void
    {
        $plan = $subscription->plan;
        $continues = $subscription->grantsAccess() && ! $subscription->isTrialRefused();
        $from = $continues && $subscription->end_date ? $subscription->end_date : today();
        [$start, $end] = $plan ? $this->periodFrom($from, $plan) : [$from, null];

        $subscription->update([
            'status' => Subscription::STATUS_ACTIVE,
            'start_date' => $continues ? ($subscription->start_date ?? $start) : $start,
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
