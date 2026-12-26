<?php

namespace Tests\Feature;

use App\Jobs\SendProductWebhook;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionService;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** A system admin manages Anysio Web customers: finds their websites, opens them in Web, hands them over. */
class AdminManagesWebsitesTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = '01jfsite000000000000000000';

    private Product $web;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(ProductSeeder::class);
        $this->web = Product::where('key', 'web')->firstOrFail();
        $this->web->update(['url' => 'https://web.example.com/', 'webhook_url' => 'https://web.example.com/hub/webhook', 'webhook_secret' => 's']);
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['is_platform_admin' => true])->save();
    }

    /** Opened by Anysio for a business: in its free trial, which has not started. */
    private function prepared(User $user): Subscription
    {
        return Subscription::create([
            'product_id' => $this->web->id, 'plan_id' => Plan::where('ref_code', 'WEB-MONTHLY')->value('id'), 'user_id' => $user->id,
            'reference' => self::SITE, 'label' => 'Sarah Guest House', 'status' => Subscription::STATUS_TRIALING,
        ]);
    }

    public function test_admin_finds_a_website_and_opens_it_in_web(): void
    {
        $user = User::factory()->create();
        $subscription = $this->prepared($user);
        $link = 'https://web.example.com/admin/websites/'.self::SITE;
        $this->actingAs($this->admin);

        $this->get(route('admin.subscriptions.index', ['search' => 'Sarah Guest', 'product' => 'web']))->assertOk()->assertSee($link)->assertSee('Free trial not started');
        $this->get(route('admin.subscriptions.index', ['product' => 'pms']))->assertOk()->assertDontSee($link);
        $this->get(route('admin.subscriptions.edit', $subscription))->assertOk()->assertSee($link)->assertSee('Start free trial today');
        $this->get(route('admin.users.show', $user))->assertOk()->assertSee($link)->assertSee('Sarah Guest House');
    }

    public function test_admin_starts_the_free_trial_once(): void
    {
        $subscription = $this->prepared(User::factory()->create());
        $days = $subscription->plan->trial_days;
        $this->assertGreaterThan(0, $days);
        $this->actingAs($this->admin)->post(route('admin.subscriptions.trial', $subscription))->assertSessionHas('success');

        $subscription->refresh();
        $this->assertTrue($subscription->isTrialing());
        $this->assertTrue($subscription->end_date->isSameDay(today()->addDays($days)));
        $this->assertTrue($subscription->trial_ends_at->isSameDay($subscription->end_date));

        $this->travel(3)->days();
        $this->post(route('admin.subscriptions.trial', $subscription))->assertSessionHasErrors('trial');
        $this->assertTrue($subscription->end_date->isSameDay($subscription->fresh()->end_date));
    }

    public function test_the_free_trial_is_not_started_for_a_customer_who_already_had_one(): void
    {
        $user = User::factory()->create();
        app(SubscriptionService::class)->subscribe($user, Plan::where('ref_code', 'WEB-MONTHLY')->firstOrFail(), options: ['reference' => 'first']);
        $subscription = $this->prepared($user);

        $this->actingAs($this->admin)->post(route('admin.subscriptions.trial', $subscription))->assertSessionHasErrors('trial');
        $this->assertNull($subscription->fresh()->end_date);
    }

    public function test_customers_cannot_start_a_trial(): void
    {
        $user = User::factory()->create();
        $subscription = $this->prepared($user);

        $this->actingAs($user)->post(route('admin.subscriptions.trial', $subscription))->assertForbidden();
        $this->assertNull($subscription->fresh()->end_date);
    }

    /** Products open admin pages by this flag, so taking it away must reach them at once. */
    public function test_products_hear_when_admin_access_changes(): void
    {
        Bus::fake([SendProductWebhook::class]);
        $this->admin->forceFill(['is_platform_admin' => false])->save();

        Bus::assertDispatched(SendProductWebhook::class, fn ($job) => $job->event === 'user.updated' && $job->data['is_platform_admin'] === false);
    }
}
