<?php

namespace App\Observers;

use App\Models\Organisation;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\ProductWebhookService;
use App\Support\AccountPayload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Tells products when an account, company, subscription or subscription invoice changes, so their local
 * copies stay current.
 */
class AccountChangeObserver
{
    private const USER_FIELDS = ['name', 'email', 'email_verified_at', 'status', 'password', 'is_platform_admin'];

    /** Invoices already queued in this request: one webhook each, sent after the commit with the final state. */
    private static array $queuedInvoices = [];

    public function __construct(private readonly ProductWebhookService $webhooks) {}

    public function saved(Model $model): void
    {
        match (true) {
            $model instanceof Organisation => $this->webhooks->dispatch('organisation.updated', AccountPayload::organisation($model)),
            $model instanceof Subscription => $this->webhooks->dispatch('subscription.updated', AccountPayload::subscription($model), $model->product),
            $model instanceof SubscriptionInvoice => $this->queueInvoice($model->id),
            $model instanceof SubscriptionPayment => $this->queueInvoice($model->subscription_invoice_id),
            default => null,
        };
    }

    /** A payment and its invoice change together; the product gets one message with both, once committed. */
    private function queueInvoice(string $invoiceId): void
    {
        if (isset(self::$queuedInvoices[$invoiceId])) {
            return;
        }
        self::$queuedInvoices[$invoiceId] = true;
        DB::afterCommit(function () use ($invoiceId) {
            unset(self::$queuedInvoices[$invoiceId]);
            $invoice = SubscriptionInvoice::with(['subscription.product', 'payments'])->find($invoiceId);
            if ($invoice) {
                $this->webhooks->dispatch('invoice.updated', AccountPayload::invoice($invoice), $invoice->subscription->product);
            }
        });
    }

    /** New accounts reach products through the API answer; only later changes are pushed. */
    public function updated(Model $model): void
    {
        if ($model instanceof User && $model->wasChanged(self::USER_FIELDS)) {
            $user = $model;
            $this->webhooks->dispatch('user.updated', AccountPayload::user($user));
        }
    }
}
