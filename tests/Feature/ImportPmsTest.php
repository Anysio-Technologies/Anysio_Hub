<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Runs the Phase 3 copy against a small PMS-shaped database. */
class ImportPmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.pms' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false]]);
        DB::purge('pms');
        $this->seed(ProductSeeder::class);
        $this->createPmsSchema();
    }

    public function test_copies_login_accounts_and_billing_with_the_same_ids(): void
    {
        $pms = DB::connection('pms');
        $now = now();
        $pms->table('users')->insert([
            ['id' => '01AGENT', 'name' => 'Agent', 'email' => 'Agent@Mail.test', 'password' => Hash::make('secret123'), 'role' => 'agentAdmin', 'status' => 'active', 'email_verified_at' => $now, 'agreed_at' => $now, 'tos_id' => '01TOS', 'deleted_at' => null, 'hub_user_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => '01STAFF', 'name' => 'Staff', 'email' => 'staff@mail.test', 'password' => Hash::make('x'), 'role' => 'staff', 'status' => 'inactive', 'email_verified_at' => null, 'agreed_at' => null, 'tos_id' => null, 'deleted_at' => null, 'hub_user_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => '01TENANTNEW', 'name' => 'Never signed in', 'email' => 'tenant_1@anysio.local', 'password' => 'x', 'role' => 'tenant', 'status' => 'active', 'email_verified_at' => null, 'agreed_at' => null, 'tos_id' => null, 'deleted_at' => null, 'hub_user_id' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => '01TENANTON', 'name' => 'Active tenant', 'email' => 'tenant@mail.test', 'password' => 'x', 'role' => 'tenant', 'status' => 'active', 'email_verified_at' => $now, 'agreed_at' => $now, 'tos_id' => null, 'deleted_at' => null, 'hub_user_id' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
        $pms->table('document_templates')->insert(['id' => '01TOS', 'category' => 'tos', 'title' => 'Terms', 'html_template' => '<p>Terms</p>', 'status' => 'active', 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('companies')->insert(['id' => '01CO', 'name' => 'Lee Realty', 'logo_path' => null, 'ssm_old_number' => null, 'ssm_new_number' => '2020', 'ssm_cert_path' => null, 'address' => 'KL', 'phone' => null, 'email' => null, 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('company_user')->insert(['id' => '01CU', 'company_id' => '01CO', 'user_id' => '01AGENT', 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('ref_code_packages')->insert(['id' => '01PKG', 'ref_code' => 'AG1', 'name' => 'Agent', 'price_mode' => 'monthly', 'price' => 9900, 'commission_rate' => 0, 'base_lease' => 30, 'max_lease_limit' => 10, 'extra_lease_price' => 500, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('user_management')->insert(['id' => '01UM', 'user_id' => '01AGENT', 'package_id' => '01PKG', 'subscription_status' => 'active', 'start_date' => '2026-12-01', 'end_date' => '2027-01-01', 'extra_lease' => 2, 'tot_price' => 9900, 'discount_rate' => 10, 'usage_count' => 5, 'role' => 'agentAdmin', 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('invoices')->insert(['id' => '01INV', 'context' => 'subscription', 'billable_type' => 'App\\Models\\UserManagement', 'billable_id' => '01UM', 'user_id' => '01AGENT', 'invoice_no' => 'INV-0001', 'period' => '2026-12-01', 'due_date' => '2026-12-08', 'total_amount' => 9900, 'amount_paid' => 9900, 'amount_balance' => 0, 'status' => 'paid', 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('invoice_items')->insert(['id' => '01II', 'invoice_id' => '01INV', 'description' => 'Agent Subscription (monthly)', 'created_at' => $now, 'updated_at' => $now]);

        $this->artisan('hub:import-pms', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, User::count());

        $this->artisan('hub:import-pms')->assertSuccessful();
        $this->artisan('hub:import-pms')->assertSuccessful(); // running again changes nothing

        $this->assertEqualsCanonicalizing(['01AGENT', '01STAFF', '01TENANTON'], User::pluck('id')->all());
        $agent = User::findOrFail('01AGENT');
        $this->assertSame('agent@mail.test', $agent->email);
        $this->assertTrue(Hash::check('secret123', $agent->password), 'people keep their password');
        $this->assertSame('inactive', User::find('01STAFF')->status);
        $this->assertSame(3, DB::table('product_user')->count(), 'everyone copied from PMS may open PMS');
        $this->assertSame('Lee Realty', $agent->ownedOrganisation()->name);
        $this->assertSame(1, $agent->consents()->count());

        $this->assertSame(30, Plan::findOrFail('01PKG')->limit('base_lease'));
        $subscription = Subscription::findOrFail('01UM');
        $this->assertSame(['01PKG', 'agentAdmin', 'active', 2, 10, '01CO'], [$subscription->plan_id, $subscription->account_role, $subscription->status, $subscription->extra_quantity, $subscription->discount_rate, $subscription->organisation_id]);
        $this->assertSame('INV-0001', SubscriptionInvoice::findOrFail('01INV')->invoice_no);

        $this->assertSame('01AGENT', $pms->table('users')->where('id', '01AGENT')->value('hub_user_id'));
        $this->assertNull($pms->table('users')->where('id', '01TENANTNEW')->value('hub_user_id'));
    }

    public function test_settled_payments_and_waiting_receipts_reach_the_hub_and_hub_progress_is_kept(): void
    {
        Storage::fake('local');
        $pmsFiles = sys_get_temp_dir().'/pms-storage-'.uniqid();
        @mkdir($pmsFiles.'/uploads/receipts', 0777, true);
        file_put_contents($pmsFiles.'/uploads/receipts/r1.png', 'receipt-bytes');
        config(['hub.pms_storage_path' => $pmsFiles]);

        $pms = DB::connection('pms');
        $schema = Schema::connection('pms');
        $schema->create('transactions', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('invoice_id'); $t->integer('amount_paid'); $t->integer('amount_applied'); $t->string('payment_method');
            $t->string('transaction_ref')->nullable(); $t->string('receipt_no')->nullable(); $t->date('payment_date'); $t->string('approved_by')->nullable();
            $t->text('remarks')->nullable(); $t->softDeletes(); $t->timestamps();
        });
        $schema->create('payments', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('invoice_id'); $t->string('submitted_by'); $t->string('receipt_path'); $t->string('transaction_ref')->nullable();
            $t->string('status'); $t->timestamps();
        });
        $now = now();
        $pms->table('users')->insert(['id' => '01AGENT', 'name' => 'Agent', 'email' => 'agent@mail.test', 'password' => 'x', 'role' => 'agentAdmin', 'status' => 'active', 'email_verified_at' => $now, 'agreed_at' => $now, 'tos_id' => null, 'deleted_at' => null, 'hub_user_id' => null, 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('ref_code_packages')->insert(['id' => '01PKG', 'ref_code' => 'AG1', 'name' => 'Agent', 'price_mode' => 'monthly', 'price' => 9900, 'commission_rate' => 0, 'base_lease' => 30, 'max_lease_limit' => 10, 'extra_lease_price' => 500, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('user_management')->insert(['id' => '01UM', 'user_id' => '01AGENT', 'package_id' => '01PKG', 'subscription_status' => 'active', 'start_date' => '2026-12-01', 'end_date' => '2027-01-01', 'extra_lease' => 0, 'tot_price' => 9900, 'discount_rate' => 0, 'usage_count' => 0, 'role' => 'agentAdmin', 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]);
        $invoice = ['context' => 'subscription', 'billable_type' => 'App\\Models\\UserManagement', 'billable_id' => '01UM', 'user_id' => '01AGENT', 'period' => '2026-12-01', 'due_date' => '2026-12-08', 'total_amount' => 9900, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now];
        $pms->table('invoices')->insert([
            $invoice + ['id' => '01PAID', 'invoice_no' => 'INV-1', 'amount_paid' => 9900, 'amount_balance' => 0, 'status' => 'paid'],
            $invoice + ['id' => '01OPEN', 'invoice_no' => 'INV-2', 'amount_paid' => 0, 'amount_balance' => 9900, 'status' => 'unpaid'],
            $invoice + ['id' => '01LOST', 'invoice_no' => 'INV-3', 'amount_paid' => 0, 'amount_balance' => 9900, 'status' => 'unpaid'],
        ]);
        $pms->table('transactions')->insert(['id' => '01TX', 'invoice_id' => '01PAID', 'amount_paid' => 9900, 'amount_applied' => 9900, 'payment_method' => 'bank_transfer', 'transaction_ref' => 'MBB123', 'receipt_no' => 'RCP-1', 'payment_date' => '2026-12-03', 'approved_by' => null, 'remarks' => null, 'deleted_at' => null, 'created_at' => $now, 'updated_at' => $now]);
        $pms->table('payments')->insert([
            ['id' => '01WAIT', 'invoice_id' => '01OPEN', 'submitted_by' => '01AGENT', 'receipt_path' => 'uploads/receipts/r1.png', 'transaction_ref' => 'CIMB9', 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
            ['id' => '01NOFILE', 'invoice_id' => '01LOST', 'submitted_by' => '01AGENT', 'receipt_path' => 'uploads/receipts/gone.png', 'transaction_ref' => null, 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->artisan('hub:import-pms', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame(0, DB::table('subscription_payments')->count());
        $this->artisan('hub:import-pms')->assertSuccessful();

        $settled = DB::table('subscription_payments')->find('01TX');
        $this->assertSame(['approved', 9900, 'MBB123', '01AGENT'], [$settled->status, (int) $settled->amount, $settled->reference, $settled->user_id]);
        $this->assertSame('2026-12-03', SubscriptionInvoice::findOrFail('01PAID')->paid_at->toDateString(), 'paid on the real payment date');
        $waiting = DB::table('subscription_payments')->find('01WAIT');
        $this->assertSame(['pending', 9900], [$waiting->status, (int) $waiting->amount]);
        $this->assertSame('receipt-bytes', Storage::disk('local')->get($waiting->proof_path));
        $noFile = DB::table('subscription_payments')->find('01NOFILE');
        $this->assertNull($noFile->proof_path);
        $this->assertStringContainsString('uploads/receipts/gone.png', $noFile->remarks);

        // The hub approves the waiting receipt and renews; running the import again keeps that.
        DB::table('subscription_payments')->where('id', '01WAIT')->update(['status' => 'approved']);
        DB::table('subscription_invoices')->where('id', '01OPEN')->update(['status' => 'paid', 'amount_paid' => 9900, 'amount_balance' => 0]);
        DB::table('subscriptions')->where('id', '01UM')->update(['end_date' => '2027-02-01']);
        $this->artisan('hub:import-pms')->assertSuccessful();

        $this->assertSame('approved', DB::table('subscription_payments')->where('id', '01WAIT')->value('status'));
        $this->assertSame('paid', DB::table('subscription_invoices')->where('id', '01OPEN')->value('status'));
        $this->assertSame('2027-02-01', Subscription::findOrFail('01UM')->end_date->toDateString());
        $this->assertSame(3, DB::table('subscription_payments')->count());
        @unlink($pmsFiles.'/uploads/receipts/r1.png');
    }

    public function test_an_email_already_on_the_hub_is_linked_not_duplicated(): void
    {
        $existing = User::factory()->create(['email' => 'owner@mail.test']);
        $now = now();
        DB::connection('pms')->table('users')->insert(['id' => '01OWNER', 'name' => 'Owner', 'email' => 'owner@mail.test', 'password' => 'x', 'role' => 'ownerAdmin', 'status' => 'active', 'email_verified_at' => $now, 'agreed_at' => $now, 'tos_id' => null, 'deleted_at' => null, 'hub_user_id' => null, 'created_at' => $now, 'updated_at' => $now]);

        $this->artisan('hub:import-pms')->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertSame($existing->id, DB::connection('pms')->table('users')->where('id', '01OWNER')->value('hub_user_id'));
    }

    private function createPmsSchema(): void
    {
        $schema = Schema::connection('pms');
        $schema->create('users', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('name'); $t->string('email'); $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('passkey_prompted_at')->nullable(); $t->string('password'); $t->string('role'); $t->string('status')->nullable();
            $t->string('tos_id')->nullable(); $t->string('privacy_id')->nullable(); $t->timestamp('agreed_at')->nullable();
            $t->string('hub_user_id')->nullable(); $t->softDeletes(); $t->timestamps();
        });
        $schema->create('document_templates', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('category'); $t->string('title'); $t->longText('html_template'); $t->string('status'); $t->softDeletes(); $t->timestamps();
        });
        $schema->create('companies', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('name'); foreach (['logo_path', 'ssm_old_number', 'ssm_new_number', 'ssm_cert_path', 'address', 'phone', 'email'] as $c) { $t->string($c)->nullable(); } $t->timestamps();
        });
        $schema->create('company_user', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('company_id'); $t->string('user_id'); $t->timestamps();
        });
        $schema->create('ref_code_packages', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('ref_code'); $t->string('name'); $t->string('price_mode');
            foreach (['price', 'commission_rate', 'base_lease', 'max_lease_limit', 'extra_lease_price'] as $c) { $t->integer($c); }
            $t->string('status'); $t->timestamps();
        });
        $schema->create('user_management', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('user_id'); $t->string('package_id')->nullable(); $t->string('subscription_status');
            $t->timestamp('start_date')->nullable(); $t->timestamp('end_date')->nullable();
            foreach (['extra_lease', 'tot_price', 'discount_rate', 'usage_count'] as $c) { $t->integer($c)->nullable(); }
            $t->string('role'); $t->softDeletes(); $t->timestamps();
        });
        $schema->create('invoices', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('context'); $t->string('billable_type')->nullable(); $t->string('billable_id')->nullable();
            $t->string('user_id')->nullable(); $t->string('invoice_no'); $t->date('period'); $t->date('due_date');
            foreach (['total_amount', 'amount_paid', 'amount_balance'] as $c) { $t->integer($c); }
            $t->string('status'); $t->softDeletes(); $t->timestamps();
        });
        $schema->create('invoice_items', function (Blueprint $t) {
            $t->string('id')->primary(); $t->string('invoice_id'); $t->string('description'); $t->timestamps();
        });
    }
}
