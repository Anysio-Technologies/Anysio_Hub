<?php

namespace Tests\Feature;

use App\Models\LegalDocument;
use App\Models\OAuthClient;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\SubscriptionService;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** Anysio prepares a website for a business before it signs up. */
class PreparedAccountTest extends TestCase
{
    use RefreshDatabase;

    private const SHOP = ['key' => 'ali-bakery', 'name' => 'Ali Bakery', 'country' => 'GB', 'plan_code' => 'WEB-MONTHLY'];

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(ProductSeeder::class);
        $client = OAuthClient::forceCreate(['name' => 'Anysio Web', 'secret' => 's', 'redirect_uris' => [], 'grant_types' => ['client_credentials'], 'revoked' => false]);
        Product::where('key', 'web')->firstOrFail()->update(['oauth_client_id' => $client->id]);
        Passport::actingAsClient($client, ['accounts']);
    }

    public function test_it_opens_an_account_nobody_can_use_yet_with_a_free_month_that_has_not_started(): void
    {
        Notification::fake();
        Mail::fake();
        LegalDocument::forceCreate(['type' => 'terms', 'title' => 'Terms', 'body' => 'x', 'published_at' => now()]);

        $this->postJson('/api/v1/accounts/prepare', self::SHOP)->assertCreated()
            ->assertJsonPath('user.email', 'web.ali-bakery@no-email.invalid')
            ->assertJsonPath('user.has_password', false)
            ->assertJsonPath('user.country', 'GB')
            ->assertJsonPath('subscription.status', 'trialing')
            ->assertJsonPath('subscription.grants_access', true)
            ->assertJsonPath('subscription.end_date', null)
            ->assertJsonPath('subscription.trial_ends_at', null)
            ->assertJsonPath('subscription.label', 'Ali Bakery')
            ->assertJsonPath('subscription.currency', 'GBP')
            ->assertJsonPath('subscription.price', 6900);

        $this->assertSame(0, User::sole()->consents()->count(), 'Nobody accepted the terms for them.');
        Notification::assertNothingSent();
        Mail::assertNothingOutgoing();
    }

    public function test_the_free_month_does_not_run_or_get_invoiced_before_it_starts(): void
    {
        $this->postJson('/api/v1/accounts/prepare', self::SHOP);
        $this->travel(90)->days();

        $this->artisan('subscriptions:renew')->assertSuccessful();

        $subscription = Subscription::sole();
        $this->assertTrue($subscription->grantsAccess());
        $this->assertSame(0, SubscriptionInvoice::count());
        $this->assertFalse(app(SubscriptionService::class)->hadTrial($subscription->user, $subscription->product_id));
    }

    public function test_asking_again_returns_the_same_account_even_after_it_was_handed_over(): void
    {
        $first = $this->postJson('/api/v1/accounts/prepare', self::SHOP)->json();
        User::sole()->update(['email' => 'ali@example.com', 'name' => 'Ali']);

        $this->postJson('/api/v1/accounts/prepare', self::SHOP)->assertOk()
            ->assertJsonPath('user.id', $first['user']['id'])
            ->assertJsonPath('user.email', 'ali@example.com')
            ->assertJsonPath('subscription.id', $first['subscription']['id']);
        $this->assertSame(1, User::count());
        $this->assertSame(1, Subscription::count());
    }

    public function test_it_checks_the_details_and_needs_a_real_package(): void
    {
        $this->postJson('/api/v1/accounts/prepare', ['key' => 'Ali Bakery', 'country' => 'gb'])
            ->assertJsonValidationErrors(['key', 'name', 'country', 'plan_code']);
        $this->postJson('/api/v1/accounts/prepare', ['plan_code' => 'NOPE'] + self::SHOP)->assertUnprocessable();
        $this->assertSame(0, User::count(), 'Nothing is left half-made.');
    }
}
