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
 */
class ProductPricing
{
    /** @var array<string, ?Plan> */
    private array $plans = [];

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

        return array_values(array_unique($codes));
    }

    /**
     * @return null|array{country: string, country_name: string, fallback: bool,
     *     packages: list<array{key: string, name: string, text: ?string, trial: ?string, interval: string,
     *     features: list<string>, currency: string, amount: int|float, price: string}>}
     */
    public function forCountry(string $productKey, ?string $country): ?array
    {
        $config = config("product_pricing.$productKey");
        if (empty($config['packages'])) {
            return null;
        }

        $default = $config['default_country'];
        $country = $country !== null && in_array($country, $this->countries($productKey), true) ? $country : null;
        $used = $country ?? $default;

        $packages = [];
        foreach ($config['packages'] as $package) {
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

        return [
            'country' => $used,
            'country_name' => config("product_pricing.countries.$used", $used),
            'fallback' => $country === null,
            'packages' => $packages,
        ];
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
