<?php

namespace Tests\Feature\Auth;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_starts_by_choosing_a_product(): void
    {
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live', 'url' => 'https://pms.test']);
        Product::create(['key' => 'social', 'name' => 'Anysio Social', 'status' => 'coming_soon']);
        Product::create(['key' => 'secret', 'name' => 'Secret Product', 'status' => 'hidden']);

        $this->get('/register')->assertOk()
            ->assertSee('Which product do you need?')
            ->assertSee(route('register.product', 'pms'))
            ->assertSee('Anysio Social')
            ->assertDontSee(route('register.product', 'social'))
            ->assertDontSee('Secret Product');
    }

    public function test_a_plan_code_in_the_link_goes_to_that_products_sign_up(): void
    {
        $product = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        Plan::create(['product_id' => $product->id, 'ref_code' => 'AGENT10', 'name' => 'Agent', 'price' => 0, 'status' => 'active']);

        $this->get('/register?plan=AGENT10')->assertRedirect(route('register.product', ['product' => 'pms', 'plan' => 'AGENT10']));
        $this->get('/register/pms?plan=AGENT10')->assertOk()->assertSee('value="AGENT10"', false)->assertDontSee('@js(', false);
        $this->get('/register?plan=UNKNOWN')->assertOk()->assertSee('Which product do you need?');

        $product->update(['url' => 'https://pms.test']);
        $this->get('/register/pms?plan=AGENT10')->assertRedirect('https://pms.test/register?plan=AGENT10');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_terms_must_be_accepted(): void
    {
        $this->post('/register', [
            'name' => 'Test User', 'email' => 'test@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('terms');

        $this->assertGuest();
    }

    public function test_registering_with_a_plan_code_creates_company_and_pending_subscription_with_invoice(): void
    {
        $product = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        Plan::create(['product_id' => $product->id, 'ref_code' => 'AGENT10', 'name' => 'Agent', 'price' => 9900, 'price_mode' => 'monthly', 'status' => 'active']);

        $this->post('/register', [
            'name' => 'Agent Lee', 'email' => 'agent@example.com', 'company_name' => 'Lee Realty',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'plan_code' => 'AGENT10', 'account_role' => 'agentAdmin', 'terms' => '1',
        ])->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'agent@example.com')->firstOrFail();
        $this->assertSame('Lee Realty', $user->ownedOrganisation()->name);

        $subscription = $user->subscriptions()->firstOrFail();
        $this->assertSame(Subscription::STATUS_PENDING, $subscription->status);
        $this->assertSame('agentAdmin', $subscription->account_role);
        $this->assertSame(9900, $subscription->invoices()->sole()->amount_balance);
    }

    public function test_pms_plan_needs_an_account_type(): void
    {
        $product = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        Plan::create(['product_id' => $product->id, 'ref_code' => 'AGENT10', 'name' => 'Agent', 'price' => 0, 'status' => 'active']);

        $this->post('/register', [
            'name' => 'Agent Lee', 'email' => 'agent@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'plan_code' => 'AGENT10', 'terms' => '1',
        ])->assertSessionHasErrors('account_role');

        $this->assertDatabaseMissing('users', ['email' => 'agent@example.com']);
    }

    public function test_product_registration_page_is_shown_for_live_products_only(): void
    {
        Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        Product::create(['key' => 'social', 'name' => 'Anysio Social', 'status' => 'coming_soon']);

        $this->get('/register/pms')->assertOk()->assertSee('Create your Anysio PMS account')->assertSee('agentAdmin');
        $this->get('/register/social')->assertNotFound();
    }

    public function test_product_registration_needs_a_plan_of_that_product(): void
    {
        $pms = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        $other = Product::create(['key' => 'social', 'name' => 'Anysio Social', 'status' => 'live']);
        Plan::create(['product_id' => $other->id, 'ref_code' => 'SOCIAL1', 'name' => 'Social', 'price' => 0, 'status' => 'active']);
        Plan::create(['product_id' => $pms->id, 'ref_code' => 'AGENT10', 'name' => 'Agent', 'price' => 0, 'status' => 'active']);
        $form = [
            'name' => 'Agent Lee', 'email' => 'agent@example.com', 'product' => 'pms',
            'password' => 'password123', 'password_confirmation' => 'password123', 'account_role' => 'agentAdmin', 'terms' => '1',
        ];

        $this->post('/register', $form)->assertSessionHasErrors('plan_code');
        $this->post('/register', $form + ['plan_code' => 'SOCIAL1'])->assertSessionHasErrors('plan_code');
        $this->assertGuest();

        $this->post('/register', $form + ['plan_code' => 'AGENT10'])->assertRedirect(route('dashboard', absolute: false));
        $user = User::where('email', 'agent@example.com')->firstOrFail();
        $this->assertTrue($user->products()->whereKey($pms->id)->exists());
    }

    public function test_invited_email_is_told_to_set_a_password_instead(): void
    {
        User::factory()->invited()->create(['email' => 'tenant@example.com']);

        $this->post('/register', [
            'name' => 'Tenant', 'email' => 'tenant@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123', 'terms' => '1',
        ])->assertSessionHasErrors(['email' => 'This email already has an Anysio account. Sign in, or use "Forgot your password?" to set a password.']);
    }
}
