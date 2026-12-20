<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\PlanCodeService;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Anysio Web: people create their Anysio account on the Hub's own form, then go straight into
 * Web's portal, which signs them in through the Hub and reads all their website subscriptions.
 */
class WebSignInTest extends TestCase
{
    use RefreshDatabase;

    private Product $web;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(ProductSeeder::class);
        $this->web = Product::where('key', 'web')->firstOrFail();
        $this->fakeIpCountries(['175.140.1.1' => 'MY']);
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Ali', 'email' => 'ali@example.com', 'product' => 'web', 'plan_code' => 'WEB-MONTHLY',
            'password' => 'password123', 'password_confirmation' => 'password123', 'terms' => '1',
        ];
    }

    public function test_without_an_address_web_sign_up_still_opens_whatsapp(): void
    {
        $this->web->update(['url' => null, 'status' => Product::STATUS_LIVE]);

        $this->get('/register/web')->assertRedirectContains('wa.me');
    }

    public function test_once_web_has_an_address_sign_up_stays_on_the_hubs_own_form(): void
    {
        $this->web->update(['url' => 'https://web.test', 'status' => Product::STATUS_LIVE]);

        $this->get('/register/web?plan=WEB-MONTHLY')->assertOk()
            ->assertSee('Create your Anysio Web account')
            ->assertSee('value="WEB-MONTHLY"', false);
    }

    public function test_other_products_with_an_address_still_use_their_own_sign_up(): void
    {
        Product::create(['key' => 'crm', 'name' => 'Anysio CRM', 'status' => 'live', 'url' => 'https://crm.test']);

        $this->get('/register/crm')->assertRedirect('https://crm.test/register');
    }

    public function test_after_sign_up_and_email_verification_the_person_lands_in_web(): void
    {
        $this->web->update(['url' => 'https://web.test', 'status' => Product::STATUS_LIVE]);
        $pms = Product::where('key', 'pms')->firstOrFail();
        $pms->update(['url' => 'https://pms.test', 'status' => Product::STATUS_LIVE]);

        $this->withServerVariables(['REMOTE_ADDR' => '175.140.1.1'])
            ->post('/register', $this->form())->assertRedirect(route('dashboard', absolute: false));
        $user = User::where('email', 'ali@example.com')->firstOrFail();
        $this->assertTrue($user->products()->whereKey($this->web->id)->exists());

        // Not verified yet: the dashboard asks for that first, and keeps the product for later.
        $this->get('/dashboard')->assertRedirect(route('verification.notice', absolute: false));

        // Even with a second product, the one they signed up for opens once.
        $user->grantProduct($pms);
        $user->markEmailAsVerified();
        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('https://web.test/auth/hub/redirect');
        $this->get('/dashboard')->assertOk()->assertSee('Open Anysio PMS');
    }

    public function test_me_lists_every_website_subscription_for_web(): void
    {
        $client = OAuthClient::forceCreate(['name' => 'Anysio Web', 'secret' => 's', 'redirect_uris' => ['https://web.test/auth/hub/callback'], 'grant_types' => ['authorization_code'], 'revoked' => false]);
        $this->web->update(['oauth_client_id' => $client->id]);
        $user = User::factory()->create();
        $user->forceFill(['country' => 'MY'])->save();
        $planCodes = app(PlanCodeService::class);
        $planCodes->redeem($user, 'WEB-MONTHLY', $this->web, ['reference' => 'site_1', 'label' => 'Ali Bakery']);
        $planCodes->redeem($user, 'WEB-MONTHLY', $this->web, ['reference' => 'site_2', 'label' => 'Ali Cafe']);

        Passport::actingAs($user, [], 'api', $client);

        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonCount(2, 'subscriptions')
            ->assertJsonPath('subscriptions.0.reference', 'site_1')
            ->assertJsonPath('subscriptions.1.label', 'Ali Cafe')
            ->assertJsonPath('subscription.reference', 'site_1');
    }
}
