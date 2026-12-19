<?php

namespace Tests\Feature;

use App\Models\Product;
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
                ->assertSee('https://wa.me/601110880912?text='.rawurlencode('Hi Anysio, I would like to ask about a website for my business.'), false)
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
}
