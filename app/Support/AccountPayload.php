<?php

namespace App\Support;

use App\Models\Organisation;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;

/**
 * The single shape products receive for accounts, in API answers and webhooks alike.
 */
final class AccountPayload
{
    public static function user(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'status' => $user->status,
            'has_password' => $user->hasPassword(),
            'updated_at' => $user->updated_at?->toIso8601String(),
        ];
    }

    public static function organisation(Organisation $organisation): array
    {
        return [
            'id' => $organisation->id,
            'name' => $organisation->name,
            'logo_url' => $organisation->logo_path ? asset('storage/'.$organisation->logo_path) : null,
            'ssm_old_number' => $organisation->ssm_old_number,
            'ssm_new_number' => $organisation->ssm_new_number,
            'address' => $organisation->address,
            'phone' => $organisation->phone,
            'email' => $organisation->email,
            'members' => $organisation->users()->get()->map(fn (User $u) => [
                'user_id' => $u->id,
                'role' => $u->pivot->role,
            ])->values()->all(),
            'updated_at' => $organisation->updated_at?->toIso8601String(),
        ];
    }

    public static function subscription(Subscription $subscription): array
    {
        $subscription->loadMissing(['plan', 'product']);
        $plan = $subscription->plan;

        return [
            'id' => $subscription->id,
            'product' => $subscription->product->key,
            'user_id' => $subscription->user_id,
            'organisation_id' => $subscription->organisation_id,
            'account_role' => $subscription->account_role,
            'status' => $subscription->status,
            'grants_access' => $subscription->grantsAccess(),
            'start_date' => $subscription->start_date?->toDateString(),
            'end_date' => $subscription->end_date?->toDateString(),
            'discount_rate' => $subscription->discount_rate,
            'extra_quantity' => $subscription->extra_quantity,
            'plan' => $plan ? [
                'id' => $plan->id,
                'ref_code' => $plan->ref_code,
                'name' => $plan->name,
                'price_mode' => $plan->price_mode,
                'price' => $plan->price,
                'commission_rate' => $plan->commission_rate,
                'limits' => (object) ($plan->limits ?? []),
                'status' => $plan->status,
            ] : null,
            'updated_at' => $subscription->updated_at?->toIso8601String(),
        ];
    }

    /** A subscription invoice with its payments, so a product can show it and take a receipt for it. */
    public static function invoice(SubscriptionInvoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'product' => $invoice->subscription->product->key,
            'subscription_id' => $invoice->subscription_id,
            'user_id' => $invoice->user_id,
            'invoice_no' => $invoice->invoice_no,
            'description' => $invoice->description,
            'period' => $invoice->period?->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'total_amount' => $invoice->total_amount,
            'amount_paid' => $invoice->amount_paid,
            'amount_balance' => $invoice->amount_balance,
            'status' => $invoice->status,
            'paid_at' => $invoice->paid_at?->toIso8601String(),
            'created_at' => $invoice->created_at?->toIso8601String(),
            'payments' => $invoice->payments->map(fn (SubscriptionPayment $payment) => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'status' => $payment->status,
                'reviewed_at' => $payment->reviewed_at?->toIso8601String(),
                'remarks' => $payment->remarks,
            ])->values()->all(),
            'updated_at' => $invoice->updated_at?->toIso8601String(),
        ];
    }
}
