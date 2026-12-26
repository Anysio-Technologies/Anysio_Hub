<?php

namespace Tests\Feature;

use App\Jobs\SendProductWebhook;
use App\Models\DocumentTemplate;
use App\Models\OAuthClient;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use App\Models\User;
use App\Notifications\ProductAccessGranted;
use App\Notifications\SetPasswordInvitation;
use App\Services\WebhookSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    public function test_a_receipt_uploaded_in_the_product_waits_for_review_and_the_outcome_is_pushed_back(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $plan = Plan::create(['product_id' => $this->product->id, 'ref_code' => 'M', 'name' => 'Monthly', 'price' => 10000, 'price_mode' => 'monthly', 'status' => 'active']);
        $invoice = app(SubscriptionService::class)->subscribe($user, $plan, 'agentAdmin')->invoices()->sole();
        $stranger = User::factory()->create();
        Passport::actingAsClient($this->client, ['accounts']);
        $paymentId = (string) Str::ulid();
        $upload = fn () => ['id' => $paymentId, 'reference' => 'MBB123', 'proof' => UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf')];

        $this->postJson("/api/v1/accounts/{$stranger->id}/invoices/{$invoice->id}/payments", $upload())->assertNotFound();
        $this->postJson("/api/v1/accounts/{$user->id}/invoices/{$invoice->id}/payments", $upload())->assertCreated()->assertJsonPath('payment.id', $paymentId);
        $this->postJson("/api/v1/accounts/{$user->id}/invoices/{$invoice->id}/payments", $upload())->assertOk(); // a retry is not a second payment
        $this->postJson("/api/v1/accounts/{$user->id}/invoices/{$invoice->id}/payments", ['id' => (string) Str::ulid(), 'proof' => UploadedFile::fake()->create('again.pdf', 20, 'application/pdf')])
            ->assertUnprocessable()->assertJsonPath('message', 'A receipt for this invoice is already waiting for review.');

        $payment = SubscriptionPayment::findOrFail($paymentId);
        $this->assertSame(['pending', 10000, 'MBB123'], [$payment->status, $payment->amount, $payment->reference]);
        Storage::disk('local')->assertExists($payment->proof_path);

        Queue::fake();
        app(SubscriptionService::class)->approvePayment($payment, User::factory()->admin()->create());

        $invoiceEvents = Queue::pushed(SendProductWebhook::class)->filter(fn ($job) => $job->event === 'invoice.updated');
        $this->assertCount(1, $invoiceEvents, 'one message per change, with the final state');
        $data = $invoiceEvents->first()->data;
        $this->assertSame(['pms', 'paid', 0, 'approved'], [$data['product'], $data['status'], $data['amount_balance'], $data['payments'][0]['status']]);
        $this->assertSame($paymentId, $data['payments'][0]['id']);
        Queue::assertPushed(SendProductWebhook::class, fn ($job) => $job->event === 'subscription.updated' && $job->data['status'] === 'active');
    }

    public function test_product_sends_its_invoice_and_receipt_layouts_and_documents_use_them(): void
    {
        $other = Product::create(['key' => 'social', 'name' => 'Social', 'status' => 'live']);
        DocumentTemplate::forceCreate(['id' => $otherId = (string) Str::ulid(), 'product_id' => $other->id, 'category' => 'invoice', 'title' => 'Theirs', 'html' => 'x', 'is_active' => true]);
        $invoiceLayout = '<h1>INVOICE {{ invoice_no }}</h1><p>{{ owner_name }}</p><table><tbody id="dynamic-invoice-tbody"><tr><td>⚙️ Dynamic Invoice Items</td></tr></tbody></table><p>{{tenant_name}}</p>';
        $send = fn (string $invoiceId, string $html) => $this->putJson('/api/v1/document-templates', [
            'issuer' => ['name' => 'Anysio Technologies', 'phone' => '0123'],
            'templates' => [
                ['id' => $invoiceId, 'category' => 'invoice', 'title' => 'Invoice', 'version' => '1.0.0', 'html' => $html],
                ['id' => $receiptId = (string) Str::ulid(), 'category' => 'receipt', 'title' => 'Receipt', 'version' => '1.0.0', 'html' => '<p>{{ receipt_no }} {{ total_amount }} {{ payment_method }}</p>'],
            ],
        ]);
        Passport::actingAsClient($this->client, ['accounts']);

        $send($otherId, 'x')->assertUnprocessable(); // never takes over another product's layout
        $send($first = (string) Str::ulid(), $invoiceLayout)->assertOk()->assertJsonPath('active.invoice', $first);
        $this->assertSame('Anysio Technologies', $this->product->fresh()->document_issuer['name']);

        $user = User::factory()->create(['name' => 'Lee <b>Agent</b>']);
        $plan = Plan::create(['product_id' => $this->product->id, 'ref_code' => 'M', 'name' => 'Monthly', 'price' => 39900, 'price_mode' => 'monthly', 'status' => 'active']);
        $billing = app(SubscriptionService::class);
        $invoice = $billing->subscribe($user, $plan, 'agentAdmin')->invoices()->sole();
        $this->assertSame($first, $invoice->document_template_id);

        // A new version is used from now on; the issued invoice keeps its own.
        $send($second = (string) Str::ulid(), '<p>NEW LAYOUT</p>')->assertOk();
        $this->assertFalse(DocumentTemplate::findOrFail($first)->is_active);
        $this->assertTrue(DocumentTemplate::findOrFail($otherId)->is_active);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.invoices.document', $invoice))->assertOk()
            ->assertSee('INVOICE '.$invoice->invoice_no, false)->assertSee('<p>Anysio Technologies</p>', false)
            ->assertSee('Lee &lt;b&gt;Agent&lt;/b&gt;', false)->assertDontSee('Dynamic Invoice Items')->assertSee('RM 399.00')->assertDontSee('NEW LAYOUT');

        $payment = $billing->recordPayment($invoice, $admin, 39900, 'bank_transfer', 'MBB1');
        $this->assertNotNull($payment->fresh()->document_template_id);
        $this->actingAs($admin)->get(route('admin.payments.receipt', $payment))->assertOk()
            ->assertSee($invoice->invoice_no.'-R1 399.00 Bank Transfer');
        $this->actingAs($user)->get(route('admin.invoices.document', $invoice))->assertForbidden();
    }

    public function test_me_returns_the_signed_in_person(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user);

        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.email', $user->email);
    }

    public function test_me_lists_the_products_the_person_can_open(): void
    {
        $user = User::factory()->create();
        $user->grantProduct($this->product);
        Product::create(['key' => 'draft', 'name' => 'Draft', 'status' => 'draft']);
        Passport::actingAs($user);

        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.key', 'pms');
    }

    public function test_account_lookup_lists_the_products_the_person_can_open(): void
    {
        $user = User::factory()->create();
        $user->grantProduct($this->product);
        Passport::actingAsClient($this->client, ['accounts']);

        $this->getJson('/api/v1/accounts/'.$user->id)->assertOk()
            ->assertJsonPath('products.0.key', 'pms')
            ->assertJsonPath('products.0.url', 'https://pms.test/auth/hub/redirect')
            ->assertJsonPath('products.0.current', true)
            ->assertJsonMissingPath('products.1');
    }

    public function test_admins_also_get_the_hub_in_their_product_list(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Passport::actingAsClient($this->client, ['accounts']);

        $this->getJson('/api/v1/accounts/'.$admin->id)->assertOk()
            ->assertJsonPath('products.0.key', 'pms')
            ->assertJsonPath('products.1.key', 'hub')
            ->assertJsonPath('products.1.url', route('dashboard'));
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
                && $request->hasHeader('User-Agent', 'AnysioHub/1.0')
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
