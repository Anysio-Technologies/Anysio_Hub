<?php

namespace Tests\Feature;

use App\Jobs\SendProductWebhook;
use App\Models\OAuthClient;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\ProductAccessGranted;
use App\Notifications\SetPasswordInvitation;
use App\Services\WebhookSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    private OAuthClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->client = OAuthClient::forceCreate([
            'name' => 'Anysio PMS', 'secret' => 'secret', 'redirect_uris' => ['https://pms.test/auth/hub/callback'],
            'grant_types' => ['authorization_code', 'client_credentials'], 'revoked' => false,
        ]);
        $this->product = Product::create([
            'key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live', 'url' => 'https://pms.test',
            'oauth_client_id' => $this->client->id, 'webhook_url' => 'https://pms.test/hub/webhook', 'webhook_secret' => str_repeat('s', 40),
        ]);
    }

    public function test_invite_creates_account_without_password_and_emails_a_set_password_link(): void
    {
        Notification::fake();
        Passport::actingAsClient($this->client, ['accounts']);

        $response = $this->postJson('/api/v1/accounts/invite', ['email' => 'Tenant@Example.com', 'name' => 'Tenant A'])
            ->assertCreated()->assertJsonPath('created', true)->assertJsonPath('user.has_password', false);

        $user = User::findOrFail($response->json('user.id'));
        $this->assertSame('tenant@example.com', $user->email);
        $this->assertTrue($user->products()->whereKey($this->product->id)->exists(), 'The invited person may open the product.');
        Notification::assertSentTo($user, SetPasswordInvitation::class);
    }

    public function test_invite_links_an_existing_account_instead_of_duplicating(): void
    {
        Notification::fake();
        $existing = User::factory()->create(['email' => 'owner@example.com']);
        Passport::actingAsClient($this->client, ['accounts']);

        $this->postJson('/api/v1/accounts/invite', ['email' => 'owner@example.com', 'name' => 'Other name'])
            ->assertOk()->assertJsonPath('created', false)->assertJsonPath('user.id', $existing->id);

        $this->assertSame(1, User::count());
        Notification::assertSentTo($existing, ProductAccessGranted::class);
    }

    public function test_api_needs_a_product_client_with_the_accounts_scope(): void
    {
        $this->postJson('/api/v1/accounts/invite', ['email' => 'a@example.com', 'name' => 'A'])->assertUnauthorized();

        Passport::actingAsClient($this->client, []);
        $this->postJson('/api/v1/accounts/invite', ['email' => 'a@example.com', 'name' => 'A'])->assertForbidden();

        $stranger = OAuthClient::forceCreate(['name' => 'Other', 'secret' => 'x', 'redirect_uris' => [], 'grant_types' => ['client_credentials'], 'revoked' => false]);
        Passport::actingAsClient($stranger, ['accounts']);
        $this->postJson('/api/v1/accounts/invite', ['email' => 'a@example.com', 'name' => 'A'])
            ->assertForbidden()->assertJsonPath('message', 'This client is not linked to an Anysio product.');
    }

    public function test_product_reads_its_own_subscription_for_an_account(): void
    {
        $user = User::factory()->create();
        $plan = Plan::create(['product_id' => $this->product->id, 'ref_code' => 'P', 'name' => 'Pro', 'price' => 0, 'limits' => ['base_lease' => 50], 'status' => 'active']);
        Subscription::create(['product_id' => $this->product->id, 'plan_id' => $plan->id, 'user_id' => $user->id, 'status' => 'active', 'account_role' => 'agentAdmin']);
        Passport::actingAsClient($this->client, ['accounts']);

        $this->getJson("/api/v1/accounts/{$user->id}/subscription")->assertOk()
            ->assertJsonPath('subscription.account_role', 'agentAdmin')
            ->assertJsonPath('subscription.grants_access', true)
            ->assertJsonPath('subscription.plan.limits.base_lease', 50);
    }

    public function test_me_returns_the_signed_in_person(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.email', $user->email);
    }

    public function test_account_changes_are_pushed_to_products_with_a_valid_signature(): void
    {
        $user = User::factory()->create();
        Queue::fake();

        // Webhooks wait for the surrounding transaction to commit.
        \Illuminate\Support\Facades\DB::transaction(fn () => $user->update(['name' => 'New Name']));

        Queue::assertPushed(SendProductWebhook::class, fn ($job) => $job->event === 'user.updated' && $job->data['name'] === 'New Name');

        $job = new SendProductWebhook($this->product->id, 'user.updated', ['id' => $user->id], 'evt1', now()->toIso8601String());
        $job->handle(new WebhookSigner);

        Http::assertSent(function ($request) {
            preg_match('/^t=(\d+),v1=([a-f0-9]{64})$/', $request->header(WebhookSigner::HEADER)[0], $m);

            return $request->url() === 'https://pms.test/hub/webhook'
                && hash_equals(hash_hmac('sha256', $m[1].'.'.$request->body(), str_repeat('s', 40)), $m[2]);
        });
    }

    public function test_first_party_products_skip_the_consent_screen(): void
    {
        $this->assertTrue($this->client->skipsAuthorization(User::factory()->create(), []));
    }

    public function test_product_logout_only_returns_to_known_products(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/sso/logout?return_to='.urlencode('https://pms.test/login'))->assertRedirect('https://pms.test/login');
        $this->assertGuest();

        $this->get('/sso/logout?return_to='.urlencode('https://evil.test/'))->assertRedirect(route('login'));
    }
}
