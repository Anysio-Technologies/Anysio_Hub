<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Database\Seeder;

/** The Anysio product list. Safe to run again: it never overwrites edits made in Admin. */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::firstOrCreate(['key' => 'pms'], [
            'name' => 'Anysio PMS',
            'tagline' => 'Property and room rental management',
            'description' => 'Manage properties, units, rooms, tenants, owners, leases, invoices, utilities and maintenance in one place.',
            'url' => env('HUB_PMS_URL'),
            'status' => Product::STATUS_LIVE,
            'sort_order' => 1,
        ]);

        Product::firstOrCreate(['key' => 'social'], [
            'name' => 'Anysio Social',
            'tagline' => 'Social media platform management',
            'description' => 'Plan, publish and track your social media accounts from one dashboard.',
            'status' => Product::STATUS_COMING_SOON,
            'sort_order' => 2,
        ]);

        $web = Product::firstOrCreate(['key' => 'web'], [
            'name' => 'Anysio Web',
            'tagline' => 'Build your own website with your own data',
            'description' => 'Create, design and manage your own business website, and share it at its own public link. First month free.',
            'url' => env('HUB_WEB_URL'),
            'status' => Product::STATUS_LIVE,
            'sort_order' => 3,
        ]);

        $this->seedPackages($web);
    }

    /**
     * Hub plans for the packages on a product's public page (config product_pricing), with their
     * country prices. Only made once: after that, admins change them in Admin -> Products.
     */
    private function seedPackages(Product $product): void
    {
        foreach (config('product_pricing.'.$product->key.'.packages', []) as $package) {
            if (blank($package['plan'] ?? null) || Plan::where('ref_code', $package['plan'])->exists()) {
                continue;
            }

            $plan = $product->plans()->create([
                'ref_code' => $package['plan'],
                'name' => $package['name'],
                'price_mode' => ($package['interval'] ?? 'month') === 'year' ? Plan::MODE_YEARLY : Plan::MODE_MONTHLY,
                'price' => Money::toSen($package['prices']['MY']['amount'] ?? 0),
                'trial_days' => (int) ($package['trial_days'] ?? 0),
                'is_public' => true,
                'status' => 'active',
            ]);

            $default = config('product_pricing.'.$product->key.'.default_country');
            foreach ($package['prices'] ?? [] as $country => $price) {
                $plan->prices()->create(['country' => $country, 'currency' => $price['currency'], 'amount' => Money::toMinor($price['amount'], $price['currency'])]);
            }
            if ($default && isset($package['prices'][$default])) {
                $price = $package['prices'][$default];
                $plan->prices()->create(['country' => PlanPrice::ANY_COUNTRY, 'currency' => $price['currency'], 'amount' => Money::toMinor($price['amount'], $price['currency'])]);
            }
        }
    }
}
