<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanCode;
use App\Models\PlanCodeRedemption;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Package codes a customer types to get a package: a plan's own public ref_code (WEB-MONTHLY, the
 * same for everyone, normal price) or a code Anysio issued (AW-7KQ4-M9XD, see PlanCode). Every place
 * that takes a code (Hub sign-up, product API, adding a website) goes through here, so the rules are
 * the same everywhere.
 *
 * Abuse protection: the same message for every invalid code so codes can't be probed, a limit on
 * tries per account/IP, single-use codes locked while they are used, and codes tied to an email or
 * country only work for that account.
 */
class PlanCodeService
{
    public const INVALID = 'This package code is not valid. Check it with Anysio.';

    /** Tries per key (IP address or account) in 10 minutes. */
    public const MAX_TRIES = 10;

    public function __construct(private readonly SubscriptionService $subscriptions) {}

    /** Upper case, no spaces; for issued codes O→0 and I/L→1, since the alphabet has neither. */
    public static function normalise(string $code): string
    {
        $code = strtoupper(preg_replace('/\s+/', '', $code) ?? '');
        if (preg_match('/^[A-Z]{2}-[0-9A-Z]{4}-[0-9A-Z]{4}$/', $code)) {
            $code = substr($code, 0, 3).strtr(substr($code, 3), ['O' => '0', 'I' => '1', 'L' => '1']);
        }

        return $code;
    }

    /**
     * The plan a code gives, and the issued code if it was one. Throws the same validation error for
     * any code that can't be used by this person for this product.
     *
     * @param  string|null  $email  the account's email (for codes tied to an email); null before it exists
     * @param  string|null  $country  the account's country (for codes tied to a country)
     * @return array{plan: Plan, code: ?PlanCode}
     */
    public function resolve(string $code, ?Product $product, ?string $email, ?string $country, string $field = 'plan_code'): array
    {
        $normalised = self::normalise($code);

        $issued = PlanCode::with('plan.product')->where('code', $normalised)->first();
        if ($issued) {
            $ok = $issued->isUsable()
                && $issued->plan->status === 'active'
                && ($product === null || $issued->plan->product_id === $product->id)
                && ($issued->email === null || ($email !== null && mb_strtolower($issued->email) === mb_strtolower($email)))
                && ($issued->country === null || $issued->country === $country);
            if (! $ok) {
                throw ValidationException::withMessages([$field => self::INVALID]);
            }

            return ['plan' => $issued->plan, 'code' => $issued];
        }

        // A plan's own code, as typed (codes like PMS's FORDE-MXQ4 are case-sensitive in PMS).
        $plan = Plan::with('product')->active()->where('is_public', true)
            ->whereIn('ref_code', array_unique([trim($code), $normalised]))
            ->when($product, fn ($query) => $query->where('product_id', $product->id))
            ->first();
        if (! $plan) {
            throw ValidationException::withMessages([$field => self::INVALID]);
        }

        return ['plan' => $plan, 'code' => null];
    }

    /**
     * Uses a code for an account: checks it again under a lock, counts the use, records who used it
     * and starts the subscription (one per reference, e.g. per website).
     *
     * @param  array{reference?: ?string, label?: ?string, account_role?: ?string, organisation?: ?\App\Models\Organisation, ip_address?: ?string}  $options
     */
    public function redeem(User $user, string $code, ?Product $product, array $options = [], string $field = 'plan_code'): Subscription
    {
        return DB::transaction(function () use ($user, $code, $product, $options, $field) {
            ['plan' => $plan, 'code' => $issued] = $this->resolve($code, $product, $user->email, $user->country, $field);

            if ($issued) {
                $issued = PlanCode::whereKey($issued->id)->lockForUpdate()->firstOrFail();
                $usedBefore = PlanCodeRedemption::where('plan_code_id', $issued->id)->where('user_id', $user->id)->exists();
                if (! $issued->isUsable() || ($usedBefore && $issued->max_uses !== null)) {
                    throw ValidationException::withMessages([$field => self::INVALID]);
                }
                $issued->increment('uses');
            }

            $subscription = $this->subscriptions->subscribe($user, $plan, $options['account_role'] ?? null, $options['organisation'] ?? null, [
                'reference' => $options['reference'] ?? '',
                'label' => $options['label'] ?? null,
                'plan_code' => $issued,
            ]);

            PlanCodeRedemption::create([
                'plan_code_id' => $issued?->id,
                'plan_id' => $plan->id,
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'code' => $issued?->code ?? $plan->ref_code,
                'ip_address' => $options['ip_address'] ?? null,
            ]);

            return $subscription;
        });
    }

    /**
     * What a code gives, to show before the person confirms: package, free days and the price
     * after them, for their country.
     *
     * @return array{plan: Plan, code: ?PlanCode, trial_days: int, currency: string, amount: int, price: string, interval: string}
     */
    public function preview(string $code, ?Product $product, ?string $email, ?string $country): array
    {
        ['plan' => $plan, 'code' => $issued] = $this->resolve($code, $product, $email, $country);
        ['currency' => $currency, 'amount' => $amount] = $plan->priceFor($country);
        $amount = $issued?->price ?? $amount;
        if ($issued?->discount_rate) {
            $amount = intdiv($amount * (100 - min(100, $issued->discount_rate)), 100);
        }

        return [
            'plan' => $plan,
            'code' => $issued,
            'trial_days' => (int) ($issued?->trial_days ?? $plan->trial_days),
            'currency' => $currency,
            'amount' => $amount,
            'price' => Money::format($amount, $currency),
            'interval' => $plan->price_mode === Plan::MODE_YEARLY ? 'year' : 'month',
        ];
    }

    /**
     * Counts a code attempt for each key and refuses once any key has had MAX_TRIES in 10 minutes.
     *
     * @param  list<string|null>  $keys  e.g. the IP address and the account id
     */
    public function throttle(array $keys, string $field = 'plan_code'): void
    {
        foreach (array_filter($keys) as $key) {
            $limiter = 'plan-code:'.sha1($key);
            if (RateLimiter::tooManyAttempts($limiter, self::MAX_TRIES)) {
                $minutes = (int) ceil(RateLimiter::availableIn($limiter) / 60);
                throw ValidationException::withMessages([$field => "Too many package code attempts. Try again in {$minutes} minute(s)."]);
            }
            RateLimiter::hit($limiter, 600);
        }
    }
}
