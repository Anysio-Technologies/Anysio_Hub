<?php

namespace App\Policies;

use App\Models\SubscriptionInvoice;
use App\Models\User;

class SubscriptionInvoicePolicy
{
    public function view(User $user, SubscriptionInvoice $invoice): bool
    {
        return $user->is_platform_admin || $invoice->user_id === $user->id;
    }

    public function pay(User $user, SubscriptionInvoice $invoice): bool
    {
        return $invoice->user_id === $user->id && $invoice->isOpen();
    }
}
