<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use App\Models\DocumentTemplate;
use App\Models\Plan;
use App\Models\PlanCode;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\PlanCodeService;
use App\Services\SubscriptionService;
use App\Support\Money;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use Tests\TestCase;

/**
 * Anysio Web sign-up: a package code gives a package, priced for the account's country, with one
 * free month per person, and one subscription per website.
 */
class PackageCodeTest extends TestCase
{
    use RefreshDatabase;

    private Product $web;

    private Plan $plan;

    private OAuthClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->seed(ProductSeeder::class);
        $this->client = OAuthClient::forceCreate(['name' => 'Anysio Web', 'secret' => 's', 'redirect_uris' => [], 'grant_types' => ['client_credentials'], 'revoked' => false]);
        $this->web = Product::where('key', 'web')->firstOrFail();
        $this->web->update(['oauth_client_id' => $this->client->id]);
        $this->plan = Plan::where('ref_code', 'WEB-MONTHLY')->firstOrFail();
        $this->fakeIpCountries(['175.140.1.1' => 'MY', '36.66.1.1' => 'ID', '81.2.69.1' => 'GB']);
    }

    private function account(string $country = 'MY', string $email = 'owner@example.com'): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['country' => $country, 'country_source' => User::COUNTRY_FROM_IP])->save();

        return $user;
    }

    public function test_the_web_package_is_seeded_with_country_prices_and_a_free_month(): void
    {
        $this->assertSame(30, $this->plan->trial_days);
        $this->assertSame(['currency' => 'MYR', 'amount' => 25000], $this->plan->priceFor('MY'));
        $this->assertSame(['currency' => 'IDR', 'amount' => 750000], $this->plan->priceFor('ID'));
        $this->assertSame(['currency' => 'USD', 'amount' => 12900], $this->plan->priceFor('DE'), 'Other countries get the default (US) price.');
    }

    public function test_api_sign_up_with_the_public_code_starts_the_free_month_at_the_country_price(): void
    {
        Passport::actingAsClient($this->client, ['accounts']);

        $response = $this->postJson('/api/v1/accounts/register', [
            'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'password123', 'terms_accepted' => true,
            'plan_code' => 'web-monthly', 'ip_address' => '175.140.1.1', 'reference' => 'site_1', 'label' => 'Ali Bakery',
        ])->assertCreated()
            ->assertJsonPath('subscription.status', Subscription::STATUS_TRIALING)
            ->assertJsonPath('subscription.grants_access', true)
            ->assertJsonPath('subscription.reference', 'site_1')
            ->assertJsonPath('subscription.currency', 'MYR')
            ->assertJsonPath('subscription.price', 25000)
            ->assertJsonPath('subscription.trial_ends_at', today()->addDays(30)->toDateString());

        $this->assertSame(0, SubscriptionInvoice::count(), 'Nothing to pay during the free month.');
        $this->assertDatabaseHas('plan_code_redemptions', ['user_id' => $response->json('user.id'), 'code' => 'WEB-MONTHLY', 'plan_code_id' => null]);
    }

    public function test_a_second_website_has_its_own_subscription_and_is_billed_at_once(): void
    {
        $user = $this->account('ID');
        Passport::actingAsClient($this->client, ['accounts']);

        $this->postJson("/api/v1/accounts/{$user->id}/subscriptions", ['plan_code' => 'WEB-MONTHLY', 'reference' => 'site_1', 'label' => 'Toko A'])
            ->assertCreated()->assertJsonPath('subscription.status', 'trialing')->assertJsonPath('subscription.currency', 'IDR');

        // Sending the same website again returns it instead of making another.
        $this->postJson("/api/v1/accounts/{$user->id}/subscriptions", ['plan_code' => 'WEB-MONTHLY', 'reference' => 'site_1'])->assertOk();

        $this->postJson("/api/v1/accounts/{$user->id}/subscriptions", ['plan_code' => 'WEB-MONTHLY', 'reference' => 'site_2', 'label' => 'Toko B'])
            ->assertCreated()->assertJsonPath('subscription.status', 'pending');

        $this->assertSame(2, $user->subscriptions()->count());
        $invoice = SubscriptionInvoice::sole();
        $this->assertSame('IDR', $invoice->currency);
        $this->assertSame(750000, $invoice->total_amount);
        $this->assertStringContainsString('for Toko B', $invoice->description);
        $this->assertSame('Rp 750,000', Money::format($invoice->total_amount, $invoice->currency));

        $this->getJson("/api/v1/accounts/{$user->id}/subscriptions")->assertOk()->assertJsonCount(2, 'subscriptions')
            ->assertJsonPath('subscriptions.1.label', 'Toko B');
    }

    public function test_the_free_month_ends_with_an_invoice_and_paying_starts_after_it(): void
    {
        $user = $this->account();
        $billing = app(SubscriptionService::class);
        $subscription = app(PlanCodeService::class)->redeem($user, 'WEB-MONTHLY', $this->web, ['reference' => 'site_1']);
        $trialEnd = $subscription->trial_ends_at->copy();

        $this->travelTo($trialEnd->copy()->subDays(config('hub.renewal_notice_days')));
        $this->artisan('subscriptions:renew')->assertSuccessful();
        $invoice = $subscription->invoices()->sole();
        $this->assertSame(25000, $invoice->total_amount);
        $this->assertTrue($invoice->due_date->isSameDay($trialEnd));

        $billing->recordPayment($invoice, User::factory()->admin()->create(), 25000, 'bank_transfer', 'REF1');
        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertTrue($subscription->end_date->isSameDay($trialEnd->copy()->addMonth()), 'The paid month starts when the free month ends.');
    }

    public function test_product_lists_its_invoices_with_the_bank_account_to_pay_into(): void
    {
        config(['hub.billing.bank_name' => 'Maybank', 'hub.billing.bank_account_no' => '5140 1234 5678']);
        $user = $this->account();
        $subscription = app(PlanCodeService::class)->redeem($user, 'WEB-MONTHLY', $this->web, ['reference' => 'site_1']);
        $this->travelTo($subscription->trial_ends_at->copy()->subDays(config('hub.renewal_notice_days')));
        $this->artisan('subscriptions:renew')->assertSuccessful();
        // Another product's invoice for the same account is not listed.
        $pms = Product::where('key', 'pms')->firstOrFail();
        $pmsPlan = Plan::create(['product_id' => $pms->id, 'ref_code' => 'PMS-M', 'name' => 'Monthly', 'price' => 9900, 'price_mode' => 'monthly', 'status' => 'active']);
        app(SubscriptionService::class)->subscribe($user, $pmsPlan);
        $this->assertSame(2, SubscriptionInvoice::where('user_id', $user->id)->count());

        Passport::actingAsClient($this->client, ['accounts']);
        $response = $this->getJson("/api/v1/accounts/{$user->id}/invoices")->assertOk();

        $response->assertJsonCount(1, 'invoices')
            ->assertJsonPath('invoices.0.product', 'web')
            ->assertJsonPath('invoices.0.subscription_id', $subscription->id)
            ->assertJsonPath('invoices.0.total_amount', 25000)
            ->assertJsonPath('pay_to.bank_name', 'Maybank')
            ->assertJsonPath('pay_to.bank_account_no', '5140 1234 5678');
    }

    public function test_a_product_shows_its_invoice_as_a_document_without_its_own_layout(): void
    {
        config(['hub.billing' => ['company' => 'Anysio', 'bank_name' => 'Maybank', 'bank_account_name' => 'ANYSIO', 'bank_account_no' => '5140 1234']]);
        Product::where('key', 'pms')->firstOrFail()->update(['document_issuer' => ['name' => 'Anysio Technologies', 'registration_no' => '202301012345']]);
        $user = $this->account('ID');
        $user->update(['name' => 'Toko <b>B</b>']);
        $subscription = app(PlanCodeService::class)->redeem($user, 'WEB-MONTHLY', $this->web, ['reference' => 'site_1']);
        $this->travelTo($subscription->trial_ends_at->copy()->subDays(config('hub.renewal_notice_days')));
        $this->artisan('subscriptions:renew')->assertSuccessful();
        $invoice = $subscription->invoices()->sole();
        $this->assertNull($invoice->document_template_id);

        Passport::actingAsClient($this->client, ['accounts']);
        $html = $this->getJson("/api/v1/accounts/{$user->id}/invoices/{$invoice->id}/document")->assertOk()
            ->assertJsonPath('title', 'Invoice '.$invoice->invoice_no)->json('html');
        foreach (['Anysio Technologies', '202301012345', 'Rp 750,000', '5140 1234', 'Toko &lt;b&gt;'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        // A ringgit invoice looks like the invoices of the product that did send a layout.
        DocumentTemplate::create(['product_id' => Product::where('key', 'pms')->value('id'), 'category' => 'invoice', 'title' => 'PMS', 'version' => '1', 'is_active' => true, 'html' => '<h1>PMS layout {{ company_name }} RM {{ total_amount }}</h1>']);
        $url = "/api/v1/accounts/{$user->id}/invoices/{$invoice->id}/document";
        $this->assertStringNotContainsString('PMS layout', $this->getJson($url)->json('html'));
        $invoice->update(['currency' => 'MYR', 'total_amount' => 25000]);
        $this->assertStringContainsString('PMS layout Anysio Technologies RM 250.00', $this->getJson($url)->json('html'));

        // Another account, or another product's invoice, is not given out.
        $other = $this->account('MY', 'other@example.com');
        $this->getJson("/api/v1/accounts/{$other->id}/invoices/{$invoice->id}/document")->assertNotFound();
        $pmsPlan = Plan::create(['product_id' => Product::where('key', 'pms')->value('id'), 'ref_code' => 'PMS-M', 'name' => 'Monthly', 'price' => 9900, 'price_mode' => 'monthly', 'status' => 'active']);
        $pmsInvoice = app(SubscriptionService::class)->subscribe($user, $pmsPlan)->invoices()->sole();
        $this->getJson("/api/v1/accounts/{$user->id}/invoices/{$pmsInvoice->id}/document")->assertNotFound();

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.invoices.document', $invoice))->assertOk()->assertSee('PMS layout');
    }

    public function test_product_client_can_send_webhooks_to_another_address(): void
    {
        $this->artisan('hub:product-client', ['product' => 'web', '--url' => 'http://anysio-web.localhost:8090', '--webhook-url' => 'http://web-app/hub/webhook'])
            ->assertSuccessful();

        $this->web->refresh();
        $this->assertSame('http://anysio-web.localhost:8090', $this->web->url);
        $this->assertSame('http://web-app/hub/webhook', $this->web->webhook_url);
    }

    public function test_an_unpaid_free_month_pauses_access(): void
    {
        $subscription = app(PlanCodeService::class)->redeem($this->account(), 'WEB-MONTHLY', $this->web);

        $this->travelTo($subscription->trial_ends_at);
        $this->artisan('subscriptions:renew')->assertSuccessful();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_PENDING, $subscription->status);
        $this->assertFalse($subscription->grantsAccess());
    }

    public function test_an_issued_code_works_once_and_can_carry_the_offer_price(): void
    {
        $code = PlanCode::create(['code' => 'AW-7KQ4-M9XD', 'plan_id' => $this->plan->id, 'country' => 'MY', 'price' => 14900, 'max_uses' => 1, 'status' => 'active']);
        $first = $this->account('MY', 'a@example.com');
        $planCodes = app(PlanCodeService::class);

        // Typed loosely: lower case, spaces, O instead of 0.
        $subscription = $planCodes->redeem($first, ' aw-7kq4-m9xd ', $this->web, ['reference' => 'site_1']);
        $this->assertSame(14900, $subscription->price);
        $this->assertSame($code->id, $subscription->plan_code_id);
        $this->assertSame(1, $code->fresh()->uses);

        $this->expectInvalid(fn () => $planCodes->redeem($this->account('MY', 'b@example.com'), 'AW-7KQ4-M9XD', $this->web));
    }

    public function test_issued_codes_check_email_country_product_date_and_status_with_one_message(): void
    {
        $planCodes = app(PlanCodeService::class);
        $make = fn (array $attributes) => PlanCode::create($attributes + ['code' => PlanCode::generateCode(), 'plan_id' => $this->plan->id, 'status' => 'active'])->code;
        $pms = Product::where('key', 'pms')->firstOrFail();

        $user = $this->account('GB', 'owner@example.com');
        $this->expectInvalid(fn () => $planCodes->redeem($user, $make(['email' => 'someone@else.com']), $this->web));
        $this->expectInvalid(fn () => $planCodes->redeem($user, $make(['country' => 'MY']), $this->web));
        $this->expectInvalid(fn () => $planCodes->redeem($user, $make(['expires_at' => now()->subMinute()]), $this->web));
        $this->expectInvalid(fn () => $planCodes->redeem($user, $make(['status' => 'disabled']), $this->web));
        $this->expectInvalid(fn () => $planCodes->redeem($user, $make([]), $pms));
        $this->expectInvalid(fn () => $planCodes->redeem($user, 'NO-SUCH-CODE', $this->web));

        $subscription = $planCodes->redeem($user, $make(['email' => 'OWNER@example.com', 'country' => 'GB', 'trial_days' => 60]), $this->web);
        $this->assertTrue($subscription->trial_ends_at->isSameDay(today()->addDays(60)));
        $this->assertSame('GBP', $subscription->currency);
    }

    public function test_a_private_plan_is_only_reachable_through_issued_codes(): void
    {
        $this->plan->update(['is_public' => false]);

        $this->expectInvalid(fn () => app(PlanCodeService::class)->redeem($this->account(), 'WEB-MONTHLY', $this->web));
    }

    public function test_code_guessing_is_limited(): void
    {
        $planCodes = app(PlanCodeService::class);
        for ($i = 0; $i < PlanCodeService::MAX_TRIES; $i++) {
            $planCodes->throttle(['203.0.113.9']);
        }

        try {
            $planCodes->throttle(['203.0.113.9']);
            $this->fail('The 11th try should be refused.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('Too many package code attempts', $e->errors()['plan_code'][0]);
        }
    }

    public function test_product_previews_a_code_and_links_the_sign_up_subscription_to_a_website(): void
    {
        $user = $this->account();
        $subscription = app(PlanCodeService::class)->redeem($user, 'WEB-MONTHLY', $this->web);
        Passport::actingAsClient($this->client, ['accounts']);

        $this->getJson('/api/v1/plan-codes/WEB-MONTHLY?ip_address=81.2.69.1')->assertOk()
            ->assertJsonPath('package.price', 'GBP 69.00')->assertJsonPath('package.trial_days', 30)->assertJsonPath('package.country', 'GB');
        $this->getJson('/api/v1/plan-codes/WRONG')->assertUnprocessable()->assertJsonPath('errors.plan_code.0', PlanCodeService::INVALID);

        $url = "/api/v1/accounts/{$user->id}/subscriptions/{$subscription->id}";
        $this->patchJson($url, ['reference' => 'site_9', 'label' => 'My shop'])->assertOk()->assertJsonPath('subscription.reference', 'site_9');
        $this->patchJson($url, ['reference' => 'site_10'])->assertUnprocessable();
        $this->patchJson($url, ['label' => 'Renamed'])->assertOk()->assertJsonPath('subscription.label', 'Renamed');

        $other = $this->account('MY', 'other@example.com');
        $this->patchJson("/api/v1/accounts/{$other->id}/subscriptions/{$subscription->id}", ['label' => 'x'])->assertNotFound();
    }

    public function test_hub_sign_up_form_takes_a_package_code(): void
    {
        $this->web->update(['url' => null]);
        config(['product_pages.web.signup_whatsapp' => null, 'product_pages.web.signup_url' => null]);

        $this->withServerVariables(['REMOTE_ADDR' => '175.140.1.1'])->post('/register', [
            'name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'password123', 'password_confirmation' => 'password123',
            'terms' => '1', 'product' => 'web', 'plan_code' => 'WEB-MONTHLY',
        ])->assertRedirect(route('dashboard', absolute: false));

        $subscription = User::where('email', 'ali@example.com')->sole()->subscriptions()->sole();
        $this->assertSame(Subscription::STATUS_TRIALING, $subscription->status);
        $this->assertSame(25000, $subscription->price);
    }

    public function test_admins_make_codes_and_set_country_prices(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.plan-codes.index', $this->web))->assertOk()->assertSee('Make codes');
        $this->post(route('admin.plan-codes.store', $this->web), [
            'plan_id' => $this->plan->id, 'quantity' => 3, 'country' => 'MY', 'price' => '149', 'note' => 'Lead batch',
        ])->assertRedirect(route('admin.plan-codes.index', $this->web));
        $this->assertSame(3, PlanCode::where('note', 'Lead batch')->where('price', 14900)->count());
        $this->assertMatchesRegularExpression('/^AW-[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}$/', PlanCode::first()->code);

        $this->post(route('admin.plan-codes.store', $this->web), ['plan_id' => $this->plan->id, 'quantity' => 2, 'email' => 'a@example.com'])
            ->assertSessionHasErrors('quantity');

        $code = PlanCode::first();
        $this->patch(route('admin.plan-codes.update', $code), ['status' => 'disabled']);
        $this->assertFalse($code->fresh()->isUsable());

        // The plan form saves country prices, and the public page shows them.
        $this->get(route('admin.plans.edit', $this->plan))->assertOk()->assertSee('Prices by country (20)')->assertSee('Any other country');
        $this->get(route('admin.products.edit', $this->web))->assertOk()->assertSee('20 country prices')->assertSee('30 days free');
        $this->put(route('admin.plans.update', $this->plan), [
            'ref_code' => 'WEB-MONTHLY', 'name' => 'Website plan', 'price_mode' => 'monthly', 'price' => '250',
            'commission_rate' => 0, 'status' => 'active', 'trial_days' => 30, 'is_public' => '1',
            'prices' => ['MY' => ['currency' => 'MYR', 'amount' => '199'], 'ID' => ['currency' => 'IDR', 'amount' => '500000'], '*' => ['currency' => 'USD', 'amount' => '99']],
        ])->assertSessionHasNoErrors();
        $this->assertSame(3, $this->plan->prices()->count());
        $this->assertSame(500000, $this->plan->fresh()->priceFor('ID')['amount']);

        $this->withServerVariables(['REMOTE_ADDR' => '175.140.1.1'])->get(route('products.show', 'web'))->assertSee('RM 199.00')->assertDontSee('RM 250.00');
    }

    private function expectInvalid(callable $attempt): void
    {
        try {
            $attempt();
            $this->fail('The code should have been refused.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertSame(PlanCodeService::INVALID, $e->errors()['plan_code'][0]);
        }
    }
}
