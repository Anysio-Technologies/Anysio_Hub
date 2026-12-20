<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Choosing a package: every package button carries its code into sign-up, "Get started" asks for a
 * package first, new packages added in admin appear by themselves, and someone with an Anysio
 * account adds the product to it instead of making a second account.
 */
class WebPackagesTest extends TestCase
{
    use RefreshDatabase;

    private Product $web;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(ProductSeeder::class);
        $this->web = Product::where('key', 'web')->firstOrFail();
        $this->web->update(['url' => 'https://web.test', 'status' => Product::STATUS_LIVE]);
        $this->fakeIpCountries(['175.140.1.1' => 'MY']);
    }

    private function yearlyPlan(): Plan
    {
        $plan = Plan::create(['product_id' => $this->web->id, 'ref_code' => 'WEB-YEARLY', 'name' => 'Website plan, yearly', 'price' => 250000,
            'price_mode' => Plan::MODE_YEARLY, 'trial_days' => 30, 'is_public' => true, 'status' => 'active']);
        $plan->prices()->create(['country' => 'MY', 'currency' => 'MYR', 'amount' => 250000]);
        $plan->prices()->create(['country' => PlanPrice::ANY_COUNTRY, 'currency' => 'USD', 'amount' => 129000]);

        return $plan;
    }

    public function test_each_package_on_the_product_page_fills_in_its_code(): void
    {
        $this->yearlyPlan();

        $this->withServerVariables(['REMOTE_ADDR' => '175.140.1.1'])->get('/products/web')->assertOk()
            ->assertSee(route('register.product', ['product' => 'web', 'plan' => 'WEB-MONTHLY']), false)
            ->assertSee(route('register.product', ['product' => 'web', 'plan' => 'WEB-YEARLY']), false)
            ->assertSee('Website plan, yearly')
            ->assertSee('RM 2,500.00');
    }

    public function test_get_started_asks_for_a_package_first(): void
    {
        $this->yearlyPlan();

        $this->withServerVariables(['REMOTE_ADDR' => '175.140.1.1'])->get('/register/web')->assertOk()
            ->assertSee('Choose your package')
            ->assertSee('data-package="WEB-MONTHLY"', false)
            ->assertSee('data-package="WEB-YEARLY"', false)
            ->assertSee('RM 250.00')
            ->assertSee('I have a package code');
    }

    public function test_a_chosen_package_opens_the_form_with_its_code(): void
    {
        $this->get('/register/web?plan=WEB-MONTHLY')->assertOk()
            ->assertSee('Create your Anysio Web account')
            ->assertSee('value="WEB-MONTHLY"', false)
            ->assertSee('Sign in with my Anysio account');

        $this->get('/register/web?plan=')->assertOk()->assertSee('Create your Anysio Web account');
    }

    public function test_hidden_or_inactive_plans_are_not_offered(): void
    {
        $this->yearlyPlan()->update(['is_public' => false]);

        $this->get('/register/web')->assertOk()->assertDontSee('WEB-YEARLY');
    }

    public function test_an_existing_account_signs_in_and_adds_the_product(): void
    {
        $this->get('/products/web/add?plan=WEB-MONTHLY')->assertRedirect(route('login', absolute: false));

        $user = User::factory()->create();
        $user->forceFill(['country' => 'MY'])->save();

        $this->actingAs($user)->get('/products/web/add?plan=WEB-MONTHLY')->assertOk()
            ->assertSee('Add Anysio Web to your account')
            ->assertSee('First month free, then RM 250.00 a month.');

        $this->actingAs($user)->post('/products/web/add', ['plan_code' => 'NOPE'])->assertSessionHasErrors('plan_code');

        $this->actingAs($user)->post('/products/web/add', ['plan_code' => 'WEB-MONTHLY'])
            ->assertRedirect('https://web.test/auth/hub/redirect');
        $this->assertTrue($user->products()->whereKey($this->web->id)->exists());
        $this->assertSame(1, $user->subscriptions()->where('product_id', $this->web->id)->count());

        // Already has it: straight into the product, no second subscription.
        $this->actingAs($user)->get('/products/web/add?plan=WEB-MONTHLY')->assertRedirect('https://web.test/auth/hub/redirect');
        $this->actingAs($user)->post('/products/web/add', ['plan_code' => 'WEB-MONTHLY'])->assertRedirect('https://web.test/auth/hub/redirect');
        $this->assertSame(1, $user->subscriptions()->where('product_id', $this->web->id)->count());
    }

    public function test_an_existing_account_only_types_the_package_code_after_signing_in(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        // From the register form: "Sign in with my Anysio account".
        $this->get('/products/web/add?plan=WEB-MONTHLY')->assertRedirect(route('login', absolute: false));
        $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertRedirect(route('products.add', ['product' => 'web', 'plan' => 'WEB-MONTHLY']));

        // Only the package code, already filled in: no name, email or password again.
        $this->get('/products/web/add?plan=WEB-MONTHLY')->assertOk()
            ->assertSee('value="WEB-MONTHLY"', false)
            ->assertDontSee('name="password"', false)
            ->assertDontSee('name="email"', false);
    }

    public function test_signed_in_visitors_add_a_package_to_their_account(): void
    {
        $this->actingAs(User::factory()->create())->get('/products/web')->assertOk()
            ->assertSee(route('products.add', ['product' => 'web', 'plan' => 'WEB-MONTHLY']), false)
            ->assertSee('Add to my account');
    }
}
