<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Invoice and receipt layouts, sent by a product (PMS: its super admin's templates).
        // Every version is kept, so an invoice still prints with the layout it was issued with.
        Schema::create('document_templates', function (Blueprint $table) {
            $table->ulid('id')->primary(); // same id as in the product
            $table->foreignUlid('product_id')->constrained()->cascadeOnDelete();
            $table->string('category'); // invoice | receipt
            $table->string('title');
            $table->string('version')->nullable();
            $table->longText('html');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->index(['product_id', 'category', 'is_active']);
        });

        // Who issues the documents (company name, phone, email, address...), as the product shows it.
        Schema::table('products', function (Blueprint $table) {
            $table->json('document_issuer')->nullable()->after('webhook_secret');
        });

        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->foreignUlid('document_template_id')->nullable()->after('status')->constrained()->nullOnDelete();
        });
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->foreignUlid('document_template_id')->nullable()->after('status')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('document_template_id'));
        Schema::table('subscription_invoices', fn (Blueprint $table) => $table->dropConstrainedForeignId('document_template_id'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('document_issuer'));
        Schema::dropIfExists('document_templates');
    }
};
