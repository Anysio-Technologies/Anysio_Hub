<?php

namespace Tests\Unit;

use App\Services\ProductPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPricingTest extends TestCase
{
    // No Hub plan exists here, so the config prices are used.
    use RefreshDatabase;

    public function test_prices_are_written_the_local_way(): void
    {
        $this->assertSame('RM 250.00', ProductPricing::format('MYR', 250));
        $this->assertSame('Rp 750,000', ProductPricing::format('IDR', 750000));
        $this->assertSame('GBP 69.00', ProductPricing::format('GBP', 69));
    }

    public function test_every_web_price_is_a_positive_normal_price_with_a_country_name(): void
    {
        $pricing = new ProductPricing;
        $names = config('product_pricing.countries');

        $this->assertContains(config('product_pricing.web.default_country'), $pricing->countries('web'));

        foreach (config('product_pricing.web.packages') as $package) {
            foreach ($package['prices'] as $country => $price) {
                $this->assertArrayHasKey($country, $names);
                $this->assertMatchesRegularExpression('/^[A-Z]{3}$/', $price['currency']);
                $this->assertGreaterThan(0, $price['amount']);
            }
        }
    }

    public function test_an_unknown_country_falls_back_to_the_default(): void
    {
        $result = (new ProductPricing)->forCountry('web', 'DE');

        $this->assertSame('US', $result['country']);
        $this->assertTrue($result['fallback']);
        $this->assertSame('USD 129.00', $result['packages'][0]['price']);
        $this->assertNull((new ProductPricing)->forCountry('pms', 'MY'));
    }
}
