<?php

namespace App\Observers;

use App\Models\Organisation;
use App\Models\Subscription;
use App\Models\User;
use App\Services\ProductWebhookService;
use App\Support\AccountPayload;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells products when an account, company or subscription changes, so their local copies stay current.
 */
class AccountChangeObserver
{
    private const USER_FIELDS = ['name', 'email', 'email_verified_at', 'status', 'password'];

    public function __construct(private readonly ProductWebhookService $webhooks) {}

    public function saved(Model $model): void
    {
        match (true) {
            $model instanceof Organisation => $this->webhooks->dispatch('organisation.updated', AccountPayload::organisation($model)),
            $model instanceof Subscription => $this->webhooks->dispatch('subscription.updated', AccountPayload::subscription($model), $model->product),
            default => null,
        };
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
