<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Package codes, prices per country, a free trial, and one subscription per website.
 * Existing PMS rows keep working: their reference is '' (one per product and person, as before),
 * currency MYR and no country prices, so the plan's own price in sen is used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            // Days free before the first invoice is due. 0 = billed at once, as PMS plans are.
            $table->unsignedSmallInteger('trial_days')->default(0)->after('commission_rate');
            // false = only usable through an issued code (plan_codes), never by typing ref_code.
            $table->boolean('is_public')->default(true)->after('trial_days');
        });

        // The price of a plan in one country, in that country's currency and its smallest unit
        // (sen, cents; whole rupiah for IDR). country '*' is the price for every other country.
        Schema::create('plan_prices', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('plan_id')->constrained()->cascadeOnDelete();
            $table->string('country', 2);
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount');
            $table->timestamps();
            $table->unique(['plan_id', 'country']);
        });

        // Codes Anysio gives to one customer or a campaign: single use by default, can expire,
        // be tied to an email or country, and carry a special price or a longer trial.
        Schema::create('plan_codes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 32)->unique();
            $table->foreignUlid('plan_id')->constrained()->restrictOnDelete();
            $table->string('country', 2)->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('price')->nullable(); // in the currency of the customer's country price
            $table->unsignedInteger('discount_rate')->nullable(); // percent, like subscriptions.discount_rate
            $table->unsignedSmallInteger('trial_days')->nullable();
            $table->unsignedInteger('max_uses')->nullable(); // null = unlimited
            $table->unsignedInteger('uses')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->string('status')->default('active')->index(); // active | disabled
            $table->string('note')->nullable();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            // What the subscription is for inside the product, e.g. an Anysio Web site id, so one
            // person can hold one subscription per website. '' for products with one per person.
            $table->string('reference', 64)->default('')->after('organisation_id');
            $table->string('label')->nullable()->after('reference'); // e.g. the website's name
            $table->string('country', 2)->nullable()->after('label');
            $table->char('currency', 3)->default('MYR')->after('country');
            // Price agreed when the subscription started, in the smallest unit; null = the plan's price.
            $table->unsignedBigInteger('price')->nullable()->after('currency');
            $table->date('trial_ends_at')->nullable()->after('end_date');
            $table->foreignUlid('plan_code_id')->nullable()->after('plan_id')->constrained()->nullOnDelete();
        });
        // Add the new key first: MySQL needs an index starting with product_id for its foreign key.
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unique(['product_id', 'user_id', 'reference']);
        });
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'user_id']);
        });

        Schema::create('plan_code_redemptions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('plan_code_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('plan_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 100);
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->index(['plan_code_id', 'user_id']);
        });

        foreach (['subscription_invoices', 'subscription_payments'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->char('currency', 3)->default('MYR')->after('id');
            });
        }
    }

    public function down(): void
    {
        foreach (['subscription_invoices', 'subscription_payments'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('currency'));
        }
        Schema::dropIfExists('plan_code_redemptions');
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->unique(['product_id', 'user_id']);
        });
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'user_id', 'reference']);
            $table->dropConstrainedForeignId('plan_code_id');
            $table->dropColumn(['reference', 'label', 'country', 'currency', 'price', 'trial_ends_at']);
        });
        Schema::dropIfExists('plan_codes');
        Schema::dropIfExists('plan_prices');
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn(['trial_days', 'is_public']));
    }
};
