<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mirrors PMS `user_management`: one subscription per account holder and product.
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('user_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('organisation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('account_role')->nullable(); // product role, e.g. agentAdmin / ownerAdmin
            $table->string('status')->default('pending')->index(); // pending | active | cancelled
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable()->index();
            $table->unsignedInteger('discount_rate')->default(0);
            $table->unsignedInteger('extra_quantity')->default(0); // PMS extra leases
            $table->timestamps();
            $table->unique(['product_id', 'user_id']);
        });

        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('subscription_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('user_id')->constrained()->restrictOnDelete();
            $table->string('invoice_no')->unique();
            $table->string('description');
            $table->date('period')->nullable();
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('total_amount');
            $table->unsignedBigInteger('amount_paid')->default(0);
            $table->unsignedBigInteger('amount_balance');
            $table->string('status')->default('unpaid')->index(); // unpaid | partial | paid | void
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('subscription_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('user_id')->constrained()->restrictOnDelete(); // payer
            $table->unsignedBigInteger('amount');
            $table->string('method')->default('bank_transfer');
            $table->string('reference')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('status')->default('pending')->index(); // pending | approved | rejected
            $table->foreignUlid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('subscriptions');
    }
};
