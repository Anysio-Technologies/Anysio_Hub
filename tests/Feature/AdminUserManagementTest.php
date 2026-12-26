<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Support\AccountPayload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $product = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        $this->plan = Plan::create(['product_id' => $product->id, 'ref_code' => 'FREE1', 'name' => 'Free', 'price' => 0, 'price_mode' => 'monthly', 'status' => 'active']);
    }

    public function test_only_platform_admins_can_open_or_create_accounts(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.users.create'))->assertForbidden();
        $this->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@example.com', 'plan_id' => $this->plan->id, 'account_role' => 'agentAdmin'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_admin_creates_a_customer_on_a_plan_and_sees_the_password_once(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.create'))->assertOk()->assertSee('FREE1');

        $response = $this->post(route('admin.users.store'), [
            'name' => 'Agent One', 'email' => 'Agent@Example.com', 'plan_id' => $this->plan->id, 'account_role' => 'agentAdmin', 'email_verified' => '1',
        ]);

        $user = User::where('email', 'agent@example.com')->sole();
        $response->assertRedirect(route('admin.users.show', $user))->assertSessionHas('new_password');
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->is_platform_admin);
        $subscription = $user->subscriptions()->sole();
        $this->assertSame([$this->plan->id, 'agentAdmin', 'active'], [$subscription->plan_id, $subscription->account_role, $subscription->status]);
    }

    public function test_customer_needs_a_plan_and_account_type_but_an_admin_does_not(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post(route('admin.users.store'), ['name' => 'A', 'email' => 'a@example.com'])->assertSessionHasErrors('plan_id');
        $this->post(route('admin.users.store'), ['name' => 'A', 'email' => 'a@example.com', 'plan_id' => $this->plan->id, 'account_role' => 'boss'])->assertSessionHasErrors('account_role');
        $this->assertDatabaseMissing('users', ['email' => 'a@example.com']);

        $this->post(route('admin.users.store'), ['name' => 'Staff', 'random_email' => '1', 'is_platform_admin' => '1'])->assertSessionHasNoErrors();
        $admin = User::where('name', 'Staff')->sole();
        $this->assertTrue($admin->is_platform_admin);
        $this->assertStringEndsWith('@no-email.invalid', $admin->email);
        $this->assertSame(0, $admin->subscriptions()->count());
    }

    public function test_admin_can_mark_an_email_verified_or_not(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $user = User::factory()->unverified()->create();
        $form = ['name' => $user->name, 'email' => $user->email, 'status' => 'active', 'is_platform_admin' => '0'];

        $this->patch(route('admin.users.update', $user), $form + ['email_verified' => '1'])->assertSessionHasNoErrors();
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->patch(route('admin.users.update', $user), $form + ['email_verified' => '0']);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_smart_scan_is_switched_on_per_subscription_and_sent_to_the_product(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $subscription = Subscription::create(['product_id' => $this->plan->product_id, 'plan_id' => $this->plan->id, 'user_id' => User::factory()->create()->id, 'status' => 'active']);
        $form = ['plan_id' => $this->plan->id, 'account_role' => 'agentAdmin', 'status' => 'active', 'discount_rate' => 0, 'extra_quantity' => 0];

        $this->assertNull(AccountPayload::subscription($subscription)['features'], 'Never set: the product keeps its own flag.');
        $this->get(route('admin.subscriptions.edit', $subscription))->assertOk()->assertSee('Smart Scan');
        $this->put(route('admin.subscriptions.update', $subscription), $form + ['features' => ['made_up']])->assertSessionHasErrors('features.0');
        $this->put(route('admin.subscriptions.update', $subscription), $form + ['features' => ['smart_scan']])->assertSessionHasNoErrors();
        $this->assertSame(['smart_scan'], AccountPayload::subscription($subscription->fresh())['features']);

        $this->put(route('admin.subscriptions.update', $subscription), $form);
        $this->assertSame([], AccountPayload::subscription($subscription->fresh())['features']);
    }
}
