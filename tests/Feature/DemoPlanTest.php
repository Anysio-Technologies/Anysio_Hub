<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Passport;
use Tests\TestCase;

class DemoPlanTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private OAuthClient $client;

    private Plan $demo;

    private Plan $paid;

    private SubscriptionService $billing;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->client = OAuthClient::forceCreate([
            'name' => 'Anysio PMS', 'secret' => 'secret', 'redirect_uris' => ['https://pms.test/auth/hub/callback'],
            'grant_types' => ['client_credentials'], 'revoked' => false,
        ]);
        $this->product = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live', 'url' => 'https://pms.test', 'oauth_client_id' => $this->client->id]);
        $this->demo = Plan::create(['product_id' => $this->product->id, 'ref_code' => 'DEMO', 'name' => 'Demo', 'price' => 0, 'price_mode' => 'monthly', 'limits' => ['demo' => 1], 'status' => 'active']);
        $this->paid = Plan::create(['product_id' => $this->product->id, 'ref_code' => 'M1', 'name' => 'Monthly', 'price' => 10000, 'price_mode' => 'monthly', 'status' => 'active']);
        $this->billing = app(SubscriptionService::class);
    }

    public function test_demo_is_free_for_one_month_then_stops_access_without_an_invoice(): void
    {
        $this->travelTo('2026-12-18');
        $subscription = $this->billing->subscribe(User::factory()->create(), $this->demo, 'agentAdmin');

        $this->assertTrue($subscription->grantsAccess());
        $this->assertSame('2027-01-18', $subscription->end_date->toDateString());

        $this->travelTo('2027-01-18');
        $this->assertNull($this->billing->processRenewal($subscription->fresh()));
        $this->assertFalse($subscription->fresh()->grantsAccess());
        $this->assertSame(0, $subscription->invoices()->count());
    }

    public function test_demo_cannot_be_taken_again(): void
    {
        $user = User::factory()->create();
        $this->billing->subscribe($user, $this->paid, 'agentAdmin');

        $this->expectException(ValidationException::class);
        $this->billing->subscribe($user, $this->demo);
    }

    public function test_expired_demo_cannot_restart_the_demo(): void
    {
        $this->travelTo('2026-12-18');
        $user = User::factory()->create();
        $this->billing->subscribe($user, $this->demo, 'agentAdmin');
        $this->travelTo('2027-02-01');

        $this->expectException(ValidationException::class);
        $this->billing->subscribe($user, $this->demo);
    }

    public function test_product_lists_paid_plans_and_switches_an_expired_demo_to_a_paid_plan_with_an_invoice(): void
    {
        $this->travelTo('2026-12-18');
        $user = User::factory()->create();
        $subscription = $this->billing->subscribe($user, $this->demo, 'agentAdmin');
        $this->travelTo('2027-01-20');
        Passport::actingAsClient($this->client, ['accounts']);

        $this->getJson("/api/v1/accounts/{$user->id}/plans")->assertOk()
            ->assertJsonPath('can_choose', true)
            ->assertJsonCount(1, 'plans')
            ->assertJsonPath('plans.0.ref_code', 'M1');

        $this->postJson("/api/v1/accounts/{$user->id}/subscription/plan", ['plan_id' => $this->demo->id])->assertStatus(422);

        $this->postJson("/api/v1/accounts/{$user->id}/subscription/plan", ['plan_id' => $this->paid->id])->assertOk()
            ->assertJsonPath('subscription.plan.ref_code', 'M1')
            ->assertJsonPath('subscription.status', 'pending')
            ->assertJsonPath('subscription.account_role', 'agentAdmin')
            ->assertJsonPath('invoice.total_amount', 10000);

        // Paying works exactly like any paid plan: one period from the payment date.
        $invoice = $subscription->invoices()->sole();
        $this->billing->recordPayment($invoice, User::factory()->admin()->create(), 10000, 'bank_transfer', 'REF1');
        $subscription->refresh();
        $this->assertTrue($subscription->grantsAccess());
        $this->assertSame('2027-02-20', $subscription->end_date->toDateString());
        $this->assertSame(SubscriptionInvoice::STATUS_PAID, $invoice->fresh()->status);

        // Now a paid customer: plan changes go through the Anysio team.
        $this->getJson("/api/v1/accounts/{$user->id}/plans")->assertJsonPath('can_choose', false);
        $this->postJson("/api/v1/accounts/{$user->id}/subscription/plan", ['plan_id' => $this->paid->id])->assertStatus(422);
    }

    public function test_admin_cannot_move_a_subscription_onto_the_demo_plan(): void
    {
        $subscription = $this->billing->subscribe(User::factory()->create(), $this->paid, 'agentAdmin');

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.subscriptions.update', $subscription), [
                'plan_id' => $this->demo->id, 'status' => 'active', 'discount_rate' => 0, 'extra_quantity' => 0,
            ])->assertSessionHasErrors('plan_id');
        $this->assertSame($this->paid->id, $subscription->fresh()->plan_id);
    }

    public function test_admin_can_mark_a_free_plan_as_demo_but_not_a_paid_one(): void
    {
        $admin = User::factory()->admin()->create();
        $fields = ['ref_code' => 'DEMO2', 'name' => 'Demo 2', 'price_mode' => 'monthly', 'commission_rate' => 0, 'status' => 'active', 'is_demo' => 1];

        $this->actingAs($admin)->post(route('admin.plans.store', $this->product), $fields + ['price' => 50])->assertSessionHasErrors('is_demo');
        $this->actingAs($admin)->post(route('admin.plans.store', $this->product), $fields + ['price' => 0])->assertSessionHasNoErrors();
        $this->assertTrue(Plan::where('ref_code', 'DEMO2')->sole()->isDemo());
    }
}
