<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Support\Money;

/**
 * Packages for a product's public page, priced for one country (config/product_pricing.php).
 * Shows the normal price in that country's currency; a country without its own price gets the
 * product's default country price. A package linked to a Hub plan ('plan' => ref_code) shows that
 * plan's country prices, which are what the customer is billed.
 *
 * Any other active, public plan of the product with country prices (added in Admin -> Products ->
 * plan -> Prices by country) is shown too, after the configured ones, so a new package needs no code
 * change. Each package carries its plan's code, which the "Get started" button fills in at sign-up.
 */
class ProductPricing
{
    /** @var array<string, ?Plan> */
    private array $plans = [];

    /** @var array<string, \Illuminate\Support\Collection<int, Plan>> */
    private array $extra = [];

    /** @return list<string> countries with a price for this product */
    public function countries(string $productKey): array
    {
        $codes = [];
        foreach (config("product_pricing.$productKey.packages", []) as $package) {
            $codes = array_merge($codes, array_keys($package['prices'] ?? []));
            if ($plan = $this->plan($package)) {
                $codes = array_merge($codes, $plan->prices->pluck('country')->reject(PlanPrice::ANY_COUNTRY)->all());
            }
        }
        foreach ($this->extraPlans($productKey, config("product_pricing.$productKey.packages", [])) as $plan) {
            $codes = array_merge($codes, $plan->prices->pluck('country')->reject(PlanPrice::ANY_COUNTRY)->all());
        }

        return array_values(array_unique($codes));
    }

    /**
     * @return null|array{country: string, country_name: string, fallback: bool,
     *     packages: list<array{key: string, code: ?string, name: string, text: ?string, trial: ?string, interval: string,
     *     features: list<string>, currency: string, amount: int|float, price: string}>}
     */
    public function forCountry(string $productKey, ?string $country): ?array
    {
        $config = config("product_pricing.$productKey", []);
        $extraPlans = $this->extraPlans($productKey, $config['packages'] ?? []);
        if (empty($config['packages']) && $extraPlans->isEmpty()) {
            return null;
        }

        $default = $config['default_country'] ?? 'US';
        $country = $country !== null && in_array($country, $this->countries($productKey), true) ? $country : null;
        $used = $country ?? $default;

        $packages = [];
        foreach ($config['packages'] ?? [] as $package) {
            if (($plan = $this->plan($package)) && $plan->prices->isNotEmpty()) {
                // The Hub plan's price; the same rule billing uses (Plan::priceFor).
                $billed = $plan->priceFor($country ?? $default);
                $price = ['currency' => $billed['currency'], 'amount' => Money::toUnits($billed['amount'], $billed['currency'])];
            } else {
                $price = $package['prices'][$used] ?? $package['prices'][$default] ?? null;
            }
            if ($price === null) {
                continue;
            }

            $packages[] = [
                'key' => $package['key'],
                'code' => $plan?->is_public ? $plan->ref_code : null,
                'name' => $package['name'],
                'text' => $package['text'] ?? null,
                'trial' => $package['trial'] ?? null,
                'interval' => $package['interval'] ?? 'month',
                'features' => $package['features'] ?? [],
                'currency' => $price['currency'],
                'amount' => $price['amount'],
                'price' => self::format($price['currency'], $price['amount']),
            ];
        }

        foreach ($extraPlans as $plan) {
            $billed = $plan->priceFor($country ?? $default);
            $amount = Money::toUnits($billed['amount'], $billed['currency']);
            $interval = $plan->price_mode === Plan::MODE_YEARLY ? 'year' : 'month';
            $packages[] = [
                'key' => $plan->ref_code,
                'code' => $plan->ref_code,
                'name' => $plan->name,
                'text' => null,
                'trial' => self::trialLabel((int) $plan->trial_days),
                'interval' => $interval,
                'features' => [],
                'currency' => $billed['currency'],
                'amount' => $amount,
                'price' => self::format($billed['currency'], $amount),
            ];
        }

        if ($packages === []) {
            return null;
        }

        return [
            'country' => $used,
            'country_name' => config("product_pricing.countries.$used", $used),
            'fallback' => $country === null,
            'packages' => $packages,
        ];
    }

    /**
     * Active public plans of the product with country prices that no configured package shows.
     *
     * @return \Illuminate\Support\Collection<int, Plan>
     */
    private function extraPlans(string $productKey, array $packages): \Illuminate\Support\Collection
    {
        $listed = array_values(array_filter(array_column($packages, 'plan')));

        return $this->extra[$productKey] ??= Plan::with('prices')->active()->where('is_public', true)
            ->whereHas('product', fn ($query) => $query->where('key', $productKey))
            ->whereHas('prices')
            ->whereNotIn('ref_code', $listed)
            ->orderBy('created_at')
            ->get();
    }

    /** "First month free", "First 14 days free", or null. */
    public static function trialLabel(int $days): ?string
    {
        return match (true) {
            $days <= 0 => null,
            $days === 30 => 'First month free',
            default => "First {$days} days free",
        };
    }

    private function plan(array $package): ?Plan
    {
        $code = $package['plan'] ?? null;
        if (blank($code)) {
            return null;
        }

        return $this->plans[$code] ??= Plan::with('prices')->active()->where('ref_code', $code)->first();
    }

    /** "RM 250.00", "Rp 750,000", "GBP 69.00". */
    public static function format(string $currency, int|float $amount): string
    {
        $style = config("product_pricing.currencies.$currency", []);
        $prefix = $style['prefix'] ?? $currency.' ';

        return $prefix.number_format($amount, $style['decimals'] ?? 2);
    }
}
