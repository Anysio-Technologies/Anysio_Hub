<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use App\Models\PaymentDetail;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

/** Admin > Payment details: the account customers pay into, and how products read it. */
class PaymentDetailsTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['company' => 'Anysio Technologies', 'bank_name' => 'Maybank', 'bank_account_name' => 'ANYSIO TECHNOLOGIES SDN. BHD.',
        'bank_account_no' => '5140 1234 5678', 'current_password' => 'password'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_an_admin_saves_the_bank_account_and_qr(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.payment-details.edit'))->assertOk()->assertSee('Payment details');
        $this->get(route('payment-details.qr'))->assertNotFound();

        $this->put(route('admin.payment-details.update'), self::FORM + ['qr' => UploadedFile::fake()->image('qr.png')])
            ->assertSessionHasNoErrors()->assertSessionHas('success');

        $details = PaymentDetail::sole();
        $this->assertSame(['Maybank', '5140 1234 5678', $admin->id], [$details->bank_name, $details->bank_account_no, $details->updated_by]);
        $first = $details->qr_path;
        $url = $details->qrUrl();

        // Customers see the QR without signing in to the Hub.
        auth()->logout();
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');

        // A new QR replaces the old file and address; removing it deletes the file.
        $this->actingAs($admin)->put(route('admin.payment-details.update'), self::FORM + ['qr' => UploadedFile::fake()->image('new.png')])->assertSessionHasNoErrors();
        $this->assertNotSame($url, $details->refresh()->qrUrl());
        Storage::disk('local')->assertMissing($first);
        $this->put(route('admin.payment-details.update'), self::FORM + ['remove_qr' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($details->refresh()->qr_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_only_an_admin_with_their_password_can_change_it(): void
    {
        $this->put(route('admin.payment-details.update'), self::FORM)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->put(route('admin.payment-details.update'), self::FORM)->assertForbidden();

        $this->actingAs(User::factory()->admin()->create());
        $this->put(route('admin.payment-details.update'), ['current_password' => 'wrong'] + self::FORM)->assertSessionHasErrors('current_password');
        $this->put(route('admin.payment-details.update'), ['bank_account_no' => 'abc'] + self::FORM)->assertSessionHasErrors('bank_account_no');
        $this->put(route('admin.payment-details.update'), self::FORM + ['qr' => UploadedFile::fake()->create('qr.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('qr');
        $this->assertSame(0, PaymentDetail::count());
    }

    public function test_products_read_the_env_values_until_the_page_is_saved(): void
    {
        config(['hub.billing' => ['company' => 'Anysio', 'bank_name' => 'CIMB', 'bank_account_name' => 'Anysio', 'bank_account_no' => '800']]);
        $this->getJson('/api/v1/payment-details')->assertUnauthorized();

        $this->seed(ProductSeeder::class);
        $client = OAuthClient::forceCreate(['name' => 'PMS', 'secret' => 's', 'redirect_uris' => [], 'grant_types' => ['client_credentials'], 'revoked' => false]);
        Product::where('key', 'pms')->firstOrFail()->update(['oauth_client_id' => $client->id]);
        Passport::actingAsClient($client, ['accounts']);
        $this->getJson('/api/v1/payment-details')->assertOk()
            ->assertExactJson(['pay_to' => ['company' => 'Anysio', 'bank_name' => 'CIMB', 'bank_account_name' => 'Anysio', 'bank_account_no' => '800', 'qr_url' => null]]);

        PaymentDetail::create(['bank_name' => 'Maybank'] + self::FORM);
        $this->getJson('/api/v1/payment-details')->assertOk()->assertJsonPath('pay_to.bank_name', 'Maybank');
    }
}
