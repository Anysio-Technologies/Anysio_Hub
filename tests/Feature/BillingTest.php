<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $product = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        $this->plan = Plan::create(['product_id' => $product->id, 'ref_code' => 'M1', 'name' => 'Monthly', 'price' => 10000, 'price_mode' => 'monthly', 'status' => 'active']);
    }

    public function test_paid_invoice_activates_subscription_for_one_period(): void
    {
        $this->travelTo('2026-12-12');
        $user = User::factory()->create();
        $billing = app(SubscriptionService::class);
        $subscription = $billing->subscribe($user, $this->plan, 'agentAdmin');
        $invoice = $subscription->invoices()->sole();

        $this->assertFalse($subscription->fresh()->grantsAccess());
        $billing->recordPayment($invoice, User::factory()->admin()->create(), 10000, 'bank_transfer', 'REF1');

        $subscription->refresh();
        $this->assertTrue($subscription->grantsAccess());
        $this->assertSame('2026-12-12', $subscription->start_date->toDateString());
        $this->assertSame('2027-01-12', $subscription->end_date->toDateString());
        $this->assertSame(SubscriptionInvoice::STATUS_PAID, $invoice->fresh()->status);
    }

    public function test_renewal_invoice_is_issued_once_and_paying_it_extends_from_the_end_date(): void
    {
        $this->travelTo('2026-12-12');
        $user = User::factory()->create();
        $subscription = Subscription::create([
            'product_id' => $this->plan->product_id, 'plan_id' => $this->plan->id, 'user_id' => $user->id,
            'status' => 'active', 'start_date' => '2026-11-15', 'end_date' => '2026-12-15',
        ]);
        $billing = app(SubscriptionService::class);

        $first = $billing->processRenewal($subscription);
        $second = $billing->processRenewal($subscription);
        $this->assertTrue($first->is($second));
        $this->assertSame(1, $subscription->invoices()->count());

        $billing->recordPayment($first, User::factory()->admin()->create(), 10000, 'cash', null);
        $this->assertSame('2027-01-15', $subscription->fresh()->end_date->toDateString());
    }

    public function test_subscription_pauses_after_end_date_without_payment(): void
    {
        $this->travelTo('2026-12-20');
        $subscription = Subscription::create([
            'product_id' => $this->plan->product_id, 'plan_id' => $this->plan->id, 'user_id' => User::factory()->create()->id,
            'status' => 'active', 'start_date' => '2026-11-15', 'end_date' => '2026-12-15',
        ]);

        $this->artisan('subscriptions:renew')->assertSuccessful();

        $this->assertSame(Subscription::STATUS_PENDING, $subscription->fresh()->status);
        $this->assertSame(1, $subscription->invoices()->open()->count());
    }

    public function test_customer_submits_proof_and_admin_approves(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $invoice = app(SubscriptionService::class)->subscribe($user, $this->plan)->invoices()->sole();

        // Customers pay in the product, which sends the proof through the API (ProductApiTest).
        app(SubscriptionService::class)->submitPayment($invoice, $user, ['reference' => 'MBB123', 'proof_path' => 'payment-proofs/receipt.pdf']);

        $payment = $invoice->payments()->sole();
        $this->assertSame('pending', $payment->status);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.payments.approve', $payment), ['amount' => '100.00'])->assertSessionHas('success');

        $this->assertTrue($user->subscriptions()->sole()->grantsAccess());
    }

    public function test_there_is_no_customer_billing_page_on_the_hub(): void
    {
        // Customers pay in the product; Anysio admins work under Admin -> Invoices.
        $this->actingAs(User::factory()->create())->get('/billing')->assertNotFound();
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('billing.index'));
    }

    public function test_payment_cannot_exceed_balance(): void
    {
        $invoice = app(SubscriptionService::class)->subscribe(User::factory()->create(), $this->plan)->invoices()->sole();

        $this->expectException(ValidationException::class);
        app(SubscriptionService::class)->recordPayment($invoice, User::factory()->admin()->create(), 20000, 'cash', null);
    }

    public function test_admin_pages_need_platform_admin(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index'))->assertOk();
    }

    public function test_admin_invoice_list_matches_the_pms_invoice_page(): void
    {
        $customer = User::factory()->create(['name' => 'Lee Agent', 'email' => 'lee@mail.test']);
        $other = User::factory()->create(['name' => 'Ana Owner']);
        $billing = app(SubscriptionService::class);
        $invoice = $billing->subscribe($customer, $this->plan, 'agentAdmin')->invoices()->sole();
        $billing->subscribe($other, $this->plan, 'ownerAdmin');
        $admin = User::factory()->admin()->create();
        $billing->submitPayment($invoice, $customer, ['reference' => 'MBB1', 'proof_path' => 'payment-proofs/x.png']);

        $this->actingAs($customer)->get(route('admin.invoices.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.invoices.index'))->assertOk()
            ->assertSeeInOrder(['Invoice No', 'Documents', 'User Details', 'Period', 'Due Date', 'Amount Details', 'Status', 'Actions', 'Remarks'])
            ->assertSee($invoice->invoice_no)->assertSee('lee@mail.test')->assertSee('View Payment Proof')
            ->assertSee('Record Payment')->assertSee('Reject Proof')->assertSee('Void')->assertSee('View Statement');
        $this->actingAs($admin)->get(route('admin.invoices.index', ['search' => 'Lee Agent']))->assertOk()->assertSee('lee@mail.test')->assertDontSee('Ana Owner');
        $this->actingAs($admin)->get(route('admin.invoices.index', ['sort' => 't_asc']))->assertOk()->assertSeeInOrder(['Ana Owner', 'Lee Agent']);
        $this->actingAs($admin)->get(route('admin.invoices.index', ['sort' => 'bogus']))->assertSessionHasErrors('sort');

        $this->actingAs($admin)->getJson(route('admin.invoices.statement'))->assertOk()
            ->assertJsonPath('html', fn (string $html) => str_contains($html, 'Outstanding invoice balance') && str_contains($html, $invoice->invoice_no));
        $this->actingAs($customer)->getJson(route('admin.invoices.statement'))->assertForbidden();
    }

    public function test_record_payment_approves_the_waiting_proof_with_the_details_entered(): void
    {
        $customer = User::factory()->create(['name' => 'Lee Agent']);
        $billing = app(SubscriptionService::class);
        $invoice = $billing->subscribe($customer, $this->plan, 'agentAdmin')->invoices()->sole();
        $admin = User::factory()->admin()->create();
        $pending = $billing->submitPayment($invoice, $customer, ['reference' => 'MBB1', 'proof_path' => 'payment-proofs/x.png']);
        $form = ['amount_paid' => '100.00', 'payment_date' => today()->subDay()->toDateString(), 'payment_method' => 'Bank Transfer',
            'transaction_ref' => 'MBB1', 'remarks' => 'Checked bank', 'payment_id' => $pending->id];

        $this->actingAs($admin)->post(route('admin.invoices.payments.store', $invoice), ['transaction_ref' => ''] + $form)->assertSessionHasErrors('transaction_ref');
        $this->actingAs($admin)->post(route('admin.invoices.payments.store', $invoice), ['payment_date' => today()->addDay()->toDateString()] + $form)->assertSessionHasErrors('payment_date');
        $this->actingAs($admin)->post(route('admin.invoices.payments.store', $invoice), $form)->assertSessionHas('success');

        $pending->refresh();
        $this->assertSame(['approved', 'Bank Transfer', 'Checked bank', today()->subDay()->toDateString()], [$pending->status, $pending->method, $pending->remarks, $pending->payment_date->toDateString()]);
        $this->assertSame([SubscriptionInvoice::STATUS_PAID, 1], [$invoice->fresh()->status, $invoice->payments()->count()]);
        $this->actingAs($admin)->getJson(route('admin.payments.receipt', $pending))->assertNotFound()
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'hub:push-templates')); // no template sent yet
        $this->actingAs($admin)->post(route('admin.invoices.payments.store', $invoice), $form)->assertSessionHas('error');
    }

    public function test_void_needs_a_reason_keeps_payments_and_rejects_a_waiting_proof(): void
    {
        $customer = User::factory()->create();
        $billing = app(SubscriptionService::class);
        $invoice = $billing->subscribe($customer, $this->plan, 'agentAdmin')->invoices()->sole();
        $admin = User::factory()->admin()->create();
        $billing->recordPayment($invoice, $admin, 4000, 'Cash', null);
        $pending = $billing->submitPayment($invoice->fresh(), $customer, ['proof_path' => 'payment-proofs/x.png']);

        $this->actingAs($admin)->post(route('admin.invoices.void', $invoice), ['reason' => ' '])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('admin.invoices.void', $invoice), ['reason' => 'Wrong plan'])->assertSessionHas('success');

        $invoice->refresh();
        $this->assertSame([SubscriptionInvoice::STATUS_VOID, 4000, 0], [$invoice->status, $invoice->amount_paid, $invoice->amount_balance]);
        $this->assertStringContainsString('Wrong plan', $invoice->remarks);
        $this->assertSame(['rejected', 'Invoice voided: Wrong plan'], [$pending->fresh()->status, $pending->fresh()->remarks]);
        $this->actingAs($admin)->post(route('admin.invoices.void', $invoice), ['reason' => 'Again'])->assertSessionHasErrors('invoice');
    }

    public function test_company_details_are_on_the_profile_page(): void
    {
        $user = User::factory()->create(['name' => 'Ali']);

        $this->actingAs($user)->get('/company')->assertRedirect(route('account.edit').'#company');
        $this->actingAs($user)->get(route('account.edit'))->assertOk()->assertSee('Save company')->assertSee('Change password');

        // A company error stays with the company form and does not touch the personal details form.
        $this->actingAs($user)->from(route('account.edit'))->post(route('organisation.update'), ['form' => 'company', 'name' => ''])
            ->assertRedirect(route('account.edit'))->assertSessionHasErrorsIn('company', 'name');

        $this->actingAs($user)->post(route('organisation.update'), ['form' => 'company', 'name' => 'Ali Properties Sdn Bhd'])->assertSessionHas('success');
        $this->assertSame('Ali Properties Sdn Bhd', $user->fresh()->ownedOrganisation()->name);
        $this->assertSame('Ali', $user->fresh()->name);
    }

    public function test_main_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        $subscription = app(SubscriptionService::class)->subscribe($admin, $this->plan, 'agentAdmin');

        foreach ([route('dashboard'),
            route('account.edit'), route('admin.subscriptions.index'), route('admin.subscriptions.edit', $subscription),
            route('admin.payments.index'), route('admin.invoices.index'), route('admin.products.index'), route('admin.products.edit', $this->plan->product_id),
            route('admin.plans.edit', $this->plan), route('admin.users.show', $admin)] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->get('/')->assertOk()->assertSee('Anysio PMS');
    }
}
