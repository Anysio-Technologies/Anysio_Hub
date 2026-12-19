<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdSenseTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT = 'ca-pub-1234567890123456';

    protected function setUp(): void
    {
        parent::setUp();

        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
    }

    private function adsOn(?string $slot = '9876543210'): void
    {
        config(['services.adsense' => [
            'enabled' => true,
            'client' => self::CLIENT,
            'slots' => ['site_footer' => $slot],
        ]]);
    }

    public function test_no_adsense_code_while_ads_are_off(): void
    {
        config(['services.adsense.enabled' => false, 'services.adsense.client' => self::CLIENT]);

        $this->get('/')->assertOk()
            ->assertDontSee('adsbygoogle')
            ->assertDontSee('google-adsense-account');
        $this->get('/ads.txt')->assertNotFound();
    }

    public function test_a_malformed_publisher_id_keeps_ads_off(): void
    {
        $this->adsOn();
        config(['services.adsense.client' => 'pub-123"><script>']);

        $this->get('/')->assertOk()->assertDontSee('adsbygoogle');
        $this->get('/ads.txt')->assertNotFound();
    }

    public function test_welcome_page_has_one_ad_band_above_the_footer(): void
    {
        $this->adsOn();

        $html = $this->get('/')->assertOk()
            ->assertSee('<meta name="google-adsense-account" content="'.self::CLIENT.'">', false)
            ->assertSee('adsbygoogle.js?client='.self::CLIENT, false)
            ->assertSee('data-ad-slot="9876543210"', false)
            ->getContent();

        $this->assertSame(1, substr_count($html, '<ins class="adsbygoogle"'));
        // The band sits after the page content and before the footer, never inside it.
        $this->assertGreaterThan(strpos($html, '</main>'), strpos($html, '<ins class="adsbygoogle"'));
        $this->assertLessThan(strpos($html, '<footer'), strpos($html, '<ins class="adsbygoogle"'));
    }

    public function test_site_can_be_verified_before_any_ad_unit_exists(): void
    {
        $this->adsOn(null);

        $this->get('/')->assertOk()
            ->assertSee('adsbygoogle.js?client='.self::CLIENT, false)
            ->assertDontSee('<ins class="adsbygoogle"', false);
    }

    public function test_pages_that_do_not_ask_for_ads_get_none(): void
    {
        $this->adsOn();

        $this->get(route('products.show', 'pms'))->assertOk()->assertDontSee('adsbygoogle');
    }

    public function test_ads_txt_lists_the_publisher_id(): void
    {
        $this->adsOn();

        $response = $this->get('/ads.txt')->assertOk();

        $this->assertStringStartsWith('text/plain', $response->headers->get('Content-Type'));
        $this->assertSame("google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0\n", $response->getContent());
    }

    public function test_preview_shows_a_placeholder_locally_but_never_in_production(): void
    {
        config(['services.adsense' => ['enabled' => false, 'client' => null, 'preview' => true, 'slots' => []]]);

        $this->get('/')->assertOk()
            ->assertSee('data-ad-preview="site_footer"', false)
            ->assertDontSee('adsbygoogle');

        $this->app['env'] = 'production';
        $this->get('/')->assertOk()->assertDontSee('data-ad-preview', false);
    }
}
