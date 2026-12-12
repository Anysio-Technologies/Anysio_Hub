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

        $this->actingAs($user)->post(route('billing.invoices.pay', $invoice), [
            'reference' => 'MBB123', 'proof' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $payment = $invoice->payments()->sole();
        $this->assertSame('pending', $payment->status);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.payments.approve', $payment), ['amount' => '100.00'])->assertSessionHas('success');

        $this->assertTrue($user->subscriptions()->sole()->grantsAccess());
    }

    public function test_people_cannot_see_or_pay_someone_elses_invoice(): void
    {
        $invoice = app(SubscriptionService::class)->subscribe(User::factory()->create(), $this->plan)->invoices()->sole();
        $other = User::factory()->create();

        $this->actingAs($other)->get(route('billing.invoices.show', $invoice))->assertForbidden();
        $this->actingAs($other)->post(route('billing.invoices.pay', $invoice), ['reference' => 'X'])->assertForbidden();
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

    public function test_main_pages_render(): void
    {
        $admin = User::factory()->admin()->create();
        $subscription = app(SubscriptionService::class)->subscribe($admin, $this->plan, 'agentAdmin');

        foreach ([route('dashboard'), route('billing.index'), route('billing.invoices.show', $subscription->invoices()->sole()),
            route('organisation.edit'), route('account.edit'), route('admin.subscriptions.index'), route('admin.subscriptions.edit', $subscription),
            route('admin.payments.index'), route('admin.products.index'), route('admin.products.edit', $this->plan->product_id),
            route('admin.plans.edit', $this->plan), route('admin.users.show', $admin)] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->get('/')->assertOk()->assertSee('Anysio PMS');
    }
}
