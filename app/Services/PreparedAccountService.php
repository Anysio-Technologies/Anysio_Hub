<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Opens an account for a business that has not signed up yet, so Anysio can set the product up for it first
 * (Anysio Web: a finished website to show). Nobody can sign in and nothing is emailed: the account has no
 * password and a placeholder address until an admin enters the real one, and no terms are accepted for them.
 * The subscription is a free trial that has not started (no end date), so it never expires or gets invoiced
 * until an admin starts it.
 */
class PreparedAccountService
{
    /** Reserved by RFC 2606: mail to it can never be delivered. */
    private const PLACEHOLDER_DOMAIN = 'no-email.invalid';

    public function __construct(private readonly PlanCodeService $planCodes) {}

    /** Asking again with the same key returns the same account and subscription, unchanged. */
    public function prepare(Product $product, string $key, string $name, string $country, string $planCode): Subscription
    {
        $key = $product->key.':'.$key;

        return DB::transaction(function () use ($product, $key, $name, $country, $planCode) {
            $user = User::where('prepared_key', $key)->lockForUpdate()->first() ?? $this->createUser($key, $name, $country);
            $user->grantProduct($product);

            $existing = $user->subscriptions()->where('product_id', $product->id)->oldest()->first();
            if ($existing) {
                return $existing;
            }

            ['plan' => $plan] = $this->planCodes->resolve($planCode, $product, $user->email, $user->country);
            ['currency' => $currency, 'amount' => $amount] = $plan->priceFor($user->country);

            return Subscription::create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'label' => $name,
                'country' => $user->country,
                'currency' => $currency,
                'price' => $plan->prices()->exists() ? $amount : null,
                'status' => Subscription::STATUS_TRIALING,
                'discount_rate' => 0,
            ]);
        });
    }

    private function createUser(string $key, string $name, string $country): User
    {
        $user = new User(['name' => $name, 'email' => str_replace(':', '.', $key).'@'.self::PLACEHOLDER_DOMAIN, 'status' => User::STATUS_ACTIVE]);
        // Not mass assignable: the country decides the account's prices.
        $user->forceFill(['prepared_key' => $key, 'country' => $country, 'country_source' => User::COUNTRY_FROM_ADMIN])->save();

        return $user;
    }
}
