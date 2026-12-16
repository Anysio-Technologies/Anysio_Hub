<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Product;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\ReceiptReader;
use App\Services\ReceiptValues;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A reader that never calls the API: it returns what a receipt would say. */
class FakeReceiptReader extends ReceiptReader
{
    public int $calls = 0;

    public function __construct(public array $printed = [], public bool $on = true) {}

    public function enabled(): bool
    {
        return $this->on;
    }

    public function read(string $contents, string $extension): ?array
    {
        $this->calls++;
        $printed = $this->printed + ['amount' => 'RM 100.00', 'date' => now()->format('d/m/Y'), 'status' => 'Successful',
            'reference' => 'TNG123456', 'payee' => 'Anysio', 'payer' => 'Tan', 'bank' => 'TNG', 'is_payment_receipt' => true, 'confidence' => 'high'];

        return ['printed' => $printed, 'amount_sen' => ReceiptValues::sen($printed['amount']), 'date' => ReceiptValues::isoDate($printed['date']),
            'successful' => ReceiptValues::successful($printed['status']), 'reference' => ReceiptValues::plainReference($printed['reference'])];
    }
}

class ReceiptReadingTest extends TestCase
{
    use RefreshDatabase;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $product = Product::create(['key' => 'pms', 'name' => 'Anysio PMS', 'status' => 'live']);
        $this->plan = Plan::create(['product_id' => $product->id, 'ref_code' => 'M1', 'name' => 'Monthly', 'price' => 10000, 'price_mode' => 'monthly', 'status' => 'active']);
    }

    private function reader(array $printed = [], bool $on = true): FakeReceiptReader
    {
        $reader = new FakeReceiptReader($printed, $on);
        $this->app->instance(ReceiptReader::class, $reader);

        return $reader;
    }

    /** @return array{User, SubscriptionInvoice} */
    private function invoice(): array
    {
        $user = User::factory()->create();

        return [$user, app(SubscriptionService::class)->subscribe($user, $this->plan)->invoices()->sole()];
    }

    private function receipt(string $name = 'receipt.png'): UploadedFile
    {
        return UploadedFile::fake()->image($name);
    }

    public function test_picking_a_receipt_reads_it_and_submitting_keeps_that_reading(): void
    {
        $reader = $this->reader();
        [$user, $invoice] = $this->invoice();
        $receipt = $this->receipt();

        $this->actingAs($user)->post(route('billing.invoices.read-receipt', $invoice), ['proof' => $receipt])
            ->assertOk()->assertJson(['read' => true, 'amount' => 'RM 100.00', 'reference' => 'TNG123456', 'amount_matches' => true, 'amount_note' => null]);

        $this->actingAs($user)->post(route('billing.invoices.pay', $invoice), ['reference' => 'TNG123456', 'proof' => $receipt])
            ->assertSessionHas('success');

        $payment = $invoice->payments()->sole();
        $this->assertSame('TNG123456', $payment->receipt_reference);
        $this->assertSame(10000, $payment->receipt_reading['amount_sen']);
        $this->assertSame(1, $reader->calls, 'The same receipt is paid for once.');
    }

    public function test_the_customer_is_told_when_the_amount_differs(): void
    {
        $this->reader(['amount' => 'RM 10.00']);
        [$user, $invoice] = $this->invoice();

        $this->actingAs($user)->post(route('billing.invoices.read-receipt', $invoice), ['proof' => $this->receipt()])
            ->assertOk()->assertJson(['amount_matches' => false, 'amount_note' => 'The receipt shows RM 10.00, but the balance is RM 100.00.']);
    }

    public function test_a_receipt_submitted_without_reading_is_read_in_the_background(): void
    {
        $reader = $this->reader();
        [$user, $invoice] = $this->invoice();

        $this->actingAs($user)->post(route('billing.invoices.pay', $invoice), ['reference' => 'X1', 'proof' => $this->receipt()]);

        $this->assertSame(1, $reader->calls);
        $this->assertNotNull($invoice->payments()->sole()->receipt_read_at);
    }

    public function test_without_a_key_payments_work_as_before(): void
    {
        $reader = $this->reader(on: false);
        [$user, $invoice] = $this->invoice();

        $this->actingAs($user)->get(route('billing.invoices.show', $invoice))->assertOk();
        $this->actingAs($user)->post(route('billing.invoices.pay', $invoice), ['reference' => 'X1', 'proof' => $this->receipt()])
            ->assertSessionHas('success');

        $this->assertSame(0, $reader->calls);
        $this->assertNull($invoice->payments()->sole()->receipt_reading);
    }

    public function test_without_smart_receipt_the_admin_sees_no_check_column(): void
    {
        $this->reader(on: false);
        [$user, $invoice] = $this->invoice();
        $this->actingAs($user)->post(route('billing.invoices.pay', $invoice), ['reference' => 'X1', 'proof' => $this->receipt()]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.payments.index'))
            ->assertOk()->assertSee('X1')->assertDontSee('Smart Receipt');
    }

    public function test_people_cannot_read_receipts_for_someone_elses_invoice(): void
    {
        $this->reader();
        [, $invoice] = $this->invoice();

        $this->actingAs(User::factory()->create())->post(route('billing.invoices.read-receipt', $invoice), ['proof' => $this->receipt()])
            ->assertForbidden();
    }

    public function test_admin_sees_which_payments_pass_and_why_others_do_not(): void
    {
        [$good, $goodInvoice] = $this->invoice();
        [$short, $shortInvoice] = $this->invoice();
        [$again, $againInvoice] = $this->invoice();

        $this->reader();
        $this->actingAs($good)->post(route('billing.invoices.pay', $goodInvoice), ['reference' => 'A', 'proof' => $this->receipt()]);
        $this->reader(['amount' => 'RM 10.00', 'reference' => 'OTHER1']);
        $this->actingAs($short)->post(route('billing.invoices.pay', $shortInvoice), ['reference' => 'B', 'proof' => $this->receipt()]);
        $this->reader(); // the first customer's receipt, uploaded again
        $this->actingAs($again)->post(route('billing.invoices.pay', $againInvoice), ['reference' => 'C', 'proof' => $this->receipt()]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('Ready to approve')
            ->assertSee('Receipt shows RM 10.00, invoice is RM 100.00')
            ->assertSee('Same reference as '.$goodInvoice->invoice_no);

        $this->assertSame(3, SubscriptionPayment::count());
    }
}
