<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_follows_product_status(): void
    {
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        Product::create(['key' => 'social', 'name' => 'Anysio Social', 'status' => 'coming_soon']);
        Product::create(['key' => 'secret', 'name' => 'Anysio Secret', 'status' => 'hidden']);

        $this->get('/')->assertOk()
            ->assertSee('Anysio PMS · Live now')
            ->assertSee('Anysio Social · Coming soon')
            ->assertSee(route('products.show', 'pms'))
            ->assertSee(route('register.product', 'pms'))
            ->assertDontSee(route('register.product', 'social'))
            ->assertDontSee('Anysio Secret')
            ->assertSee('Not a perfect fit?');
    }

    public function test_product_pages(): void
    {
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        Product::create(['key' => 'social', 'name' => 'Anysio Social', 'status' => 'coming_soon']);
        Product::create(['key' => 'other', 'name' => 'Anysio Other', 'status' => 'live', 'description' => 'Something new.']);
        Product::create(['key' => 'secret', 'name' => 'Anysio Secret', 'status' => 'hidden']);

        $this->get(route('products.show', 'pms'))->assertOk()
            ->assertSee('Water and utilities')
            ->assertSee(route('register.product', 'pms'))
            ->assertSee('Anysio PMS not quite right for you?');

        // Coming soon: described, but nobody can sign up yet.
        $this->get(route('products.show', 'social'))->assertOk()
            ->assertSee('Approval workflow')
            ->assertSee('is coming soon', false)
            ->assertDontSee(route('register.product', 'social'));

        // No words written for it yet: its own description is used.
        $this->get(route('products.show', 'other'))->assertOk()->assertSee('Something new.');

        $this->get(route('products.show', 'secret'))->assertNotFound();
        $this->get('/products/nothing')->assertNotFound();
    }

    public function test_our_services_menu_lists_products_and_built_to_order_services(): void
    {
        config(['hub.whatsapp' => '601110880912']);
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        Product::create(['key' => 'social', 'name' => 'Anysio Social', 'status' => 'coming_soon']);
        Product::create(['key' => 'secret', 'name' => 'Anysio Secret', 'status' => 'hidden']);

        // On every public page, not just the home page.
        foreach (['/', route('products.show', 'pms'), route('demo.create')] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Our services')
                ->assertSee(route('products.show', 'pms'))
                ->assertSee(route('products.show', 'social'))
                ->assertDontSee(route('products.show', 'secret'))
                ->assertSee('Customised system')
                ->assertSee('https://wa.me/601110880912?text='.rawurlencode('Hi Anysio, I would like to ask about a customised system for my business.'), false)
                ->assertSee('Anysio subscription service');
        }
    }

    public function test_home_page_shows_how_products_work_together(): void
    {
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);

        $this->get('/')->assertOk()
            ->assertSee('id="together"', false)
            ->assertSee('Smart Scan inside Anysio PMS');
    }

    public function test_booking_a_demo(): void
    {
        config(['hub.whatsapp' => '601110880912']);
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        Product::create(['key' => 'social', 'name' => 'Anysio Social', 'status' => 'live']);

        // PMS is tried on its demo site; everything else is booked on WhatsApp.
        $this->get(route('demo.create', ['product' => 'social']))->assertOk()
            ->assertSee('Continue to demo registration')
            ->assertSee('https://wa.me/601110880912?text='.rawurlencode('Hi Anysio, I would like to book a demo of Anysio Social.'), false)
            ->assertSee('https://wa.me/601110880912?text='.rawurlencode('Hi Anysio, I would like to book a demo and talk about a customised solution.'), false);

        $register = config('product_pages.pms.demo.register_url');
        $ref = config('product_pages.pms.demo.ref_code');
        $this->post(route('demo.start'), ['product' => 'pms', 'role' => 'owner'])
            ->assertRedirect($register.'?role=owner&has_agent=no&ref_code='.$ref);
        $this->post(route('demo.start'), ['product' => 'pms', 'role' => 'agent'])
            ->assertRedirect($register.'?role=agent&ref_code='.$ref);

        $this->post(route('demo.start'), ['product' => 'pms'])->assertSessionHasErrors('role');
        $this->post(route('demo.start'), ['product' => 'social', 'role' => 'owner'])->assertSessionHasErrors('product');
    }

    public function test_home_page_in_each_language(): void
    {
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);

        // English by default, with the language menu and links to the other languages.
        $this->get('/')->assertOk()->assertSee('<html lang="en">', false)
            ->assertSee('Technology that solves it for')
            ->assertSee('hreflang="ms"', false)->assertSee('Bahasa Melayu')->assertSee('中文');

        // The browser's language is used when nothing was chosen.
        $this->withHeader('Accept-Language', 'zh-CN,zh;q=0.9')->get('/')->assertOk()
            ->assertSee('<html lang="zh-CN">', false)->assertSee('用科技，为')->assertSee('预约演示');

        $this->flushHeaders();

        // Unknown languages fall back to English.
        $this->get('/?lang=xx')->assertOk()->assertSee('<html lang="en">', false);

        // ?lang= switches and is remembered in a cookie.
        $this->get('/?lang=ms')->assertOk()->assertSee('<html lang="ms">', false)
            ->assertSee('Teknologi yang menyelesaikannya untuk')->assertSee('Tempah demo')->assertSee('Kurang sesuai?')
            ->assertDontSee('Book a demo')->assertCookie('locale', 'ms');
        $this->withCookie('locale', 'ms')->get('/')->assertSee('Tempah demo');
    }

    public function test_every_translation_has_the_english_keys(): void
    {
        $en = array_keys(json_decode(file_get_contents(lang_path('ms.json')), true));

        $this->assertSame($en, array_keys(json_decode(file_get_contents(lang_path('zh_CN.json')), true)));
        foreach (['ms', 'zh_CN'] as $locale) {
            $this->assertCount(5, trans('site.hero.words', [], $locale), $locale);
        }
    }

    public function test_anysio_web_replaces_the_website_service_in_our_services(): void
    {
        config(['hub.whatsapp' => '601110880912']);
        $this->seed(ProductSeeder::class);

        $this->get('/')->assertOk()
            ->assertSee('Anysio Web')
            ->assertSee(route('products.show', 'web'))
            ->assertSee('Build your own website with your own data')
            ->assertDontSee(rawurlencode('Hi Anysio, I would like to ask about a website for my business.'), false);
    }

    public function test_anysio_web_product_page(): void
    {
        $this->seed(ProductSeeder::class);

        $this->get(route('products.show', 'web'))->assertOk()
            ->assertSee('Build your own website with your own data.')
            ->assertSee('Modern, mobile-friendly templates')
            ->assertSee('Your own public link')
            ->assertSee('What is Anysio Web?')
            ->assertSee('An online shop: no cart, checkout or online payments')
            ->assertSee('Simple monthly pricing')
            ->assertSee('Start your free month')
            ->assertSee(route('register.product', 'web'))
            ->assertSee(route('demo.create', ['product' => 'web']));
    }

    public function test_anysio_web_get_started_goes_to_whatsapp_until_the_app_is_set_up(): void
    {
        config(['hub.whatsapp' => '601110880912']);
        $this->seed(ProductSeeder::class);

        $this->get(route('register.product', 'web'))
            ->assertRedirect('https://wa.me/601110880912?text='.rawurlencode('Hi Anysio, I would like to start my free month of Anysio Web.'));
    }

    public function test_anysio_web_get_started_uses_the_configured_address(): void
    {
        $this->seed(ProductSeeder::class);
        $web = Product::where('key', 'web')->firstOrFail();

        // With its own address in Admin -> Products, sign-up stays on the Hub (hub_signup): choose a package first.
        $web->update(['url' => 'https://web.anysio.test']);
        $this->get(route('register.product', 'web'))->assertOk()->assertSee('Choose your package');
        $this->get(route('register.product', ['product' => 'web', 'plan' => 'WEB-MONTHLY']))->assertOk()->assertSee('Create your Anysio Web account');

        // Without hub_signup, the product's own sign-up page is used.
        config(['product_pages.web.hub_signup' => false]);
        $this->get(route('register.product', 'web'))->assertRedirect('https://web.anysio.test/register');

        // An explicit sign-up link wins.
        config(['product_pages.web.signup_url' => 'https://web.anysio.test/start-trial']);
        $this->get(route('register.product', 'web'))->assertRedirect('https://web.anysio.test/start-trial');

        // Anything that is not an http(s) address is ignored.
        config(['product_pages.web.signup_url' => 'javascript:alert(1)']);
        $this->get(route('register.product', 'web'))->assertRedirect('https://web.anysio.test/register');
    }

    public function test_anysio_web_demo_is_booked_on_whatsapp(): void
    {
        config(['hub.whatsapp' => '601110880912']);
        $this->seed(ProductSeeder::class);

        $this->get(route('demo.create', ['product' => 'web']))->assertOk()
            ->assertSee('Anysio Web')
            ->assertSee('https://wa.me/601110880912?text='.rawurlencode('Hi Anysio, I would like to book a demo of Anysio Web.'), false);

        $this->post(route('demo.start'), ['product' => 'web', 'role' => 'owner'])->assertSessionHasErrors('product');
    }

    public function test_product_seeder_can_run_again_without_overwriting_admin_edits(): void
    {
        $this->seed(ProductSeeder::class);
        Product::where('key', 'web')->update(['status' => Product::STATUS_COMING_SOON]);

        $this->seed(ProductSeeder::class);

        $this->assertSame(1, Product::where('key', 'web')->count());
        $this->assertSame(Product::STATUS_COMING_SOON, Product::where('key', 'web')->value('status'));
    }

    public function test_anysio_web_packages_show_the_normal_price_for_the_country_of_the_visitors_ip(): void
    {
        $this->seed(ProductSeeder::class);
        $this->fakeIpCountries(['175.140.1.1' => 'MY', '81.2.69.1' => 'GB', '36.66.1.1' => 'ID', '5.9.1.1' => 'DE']);
        $page = route('products.show', 'web');
        $from = fn (string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip]);

        $from('175.140.1.1')->get($page)->assertOk()
            ->assertSee('RM 250.00')
            ->assertSee('<strong style="color:#1e293b">Malaysia</strong>', false)
            ->assertDontSee('RM 149'); // the offer price is never shown

        $from('81.2.69.1')->get($page)->assertOk()->assertSee('GBP 69.00');
        $from('36.66.1.1')->get($page)->assertOk()->assertSee('Rp 750,000');

        // A country without its own price, or an address we can't place, gets the standard (US) price.
        $from('5.9.1.1')->get($page)->assertOk()->assertSee('USD 129.00')->assertSee("We couldn't match your location", false);
        $from('127.0.0.1')->get($page)->assertOk()->assertSee('USD 129.00');
    }

    public function test_visitors_cannot_choose_another_countrys_price(): void
    {
        $this->seed(ProductSeeder::class);
        $this->fakeIpCountries(['81.2.69.1' => 'GB']);
        $page = route('products.show', 'web');

        // No picker, and the old ways of choosing a country (link, cookie, browser language) are ignored.
        $this->withServerVariables(['REMOTE_ADDR' => '81.2.69.1'])->withCookie('country', 'PH')
            ->withHeader('Accept-Language', 'ms-MY')->get($page.'?country=MY')->assertOk()
            ->assertSee('GBP 69.00')
            ->assertDontSee('RM 250.00')
            ->assertDontSee('pricing-country', false)
            ->assertCookieMissing('country');
    }

    public function test_the_proxy_country_header_is_used_only_when_configured(): void
    {
        $this->seed(ProductSeeder::class);
        $this->fakeIpCountries(['81.2.69.1' => 'GB']);
        $page = route('products.show', 'web');
        $request = fn () => $this->withServerVariables(['REMOTE_ADDR' => '81.2.69.1'])->withHeader('CF-IPCountry', 'KE');

        // Not trusted until it is configured, because anyone can send it.
        $request()->get($page)->assertSee('GBP 69.00');

        config(['hub.geo_country_header' => 'CF-IPCountry']);
        $request()->get($page)->assertSee('KES 8,000.00');
    }

    public function test_products_without_packages_show_no_prices(): void
    {
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);

        $this->get(route('products.show', 'pms'))->assertOk()
            ->assertDontSee('id="pricing"', false)
            ->assertDontSee('See prices');
    }
}
