<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('key')->unique(); // e.g. pms, social
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->text('description')->nullable();
            $table->string('url')->nullable();
            $table->string('status')->default('live')->index(); // live | coming_soon | hidden
            $table->unsignedInteger('sort_order')->default(0);
            // OAuth client the product signs in with, and where account changes are pushed.
            $table->uuid('oauth_client_id')->nullable()->unique();
            $table->string('webhook_url')->nullable();
            $table->text('webhook_secret')->nullable();
            $table->timestamps();
        });

        // Mirrors PMS `ref_code_packages`; amounts are in sen like PMS.
        Schema::create('plans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained()->restrictOnDelete();
            $table->string('ref_code')->unique();
            $table->string('name');
            $table->string('price_mode')->default('monthly')->index(); // monthly | yearly
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedInteger('commission_rate')->default(0);
            // Product specific limits, e.g. PMS base_lease, max_lease_limit, extra_lease_price.
            $table->json('limits')->nullable();
            $table->string('status')->default('active')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
        Schema::dropIfExists('products');
    }
};
