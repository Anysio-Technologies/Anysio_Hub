<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What ReceiptReader read from the uploaded receipt. Only a help for the admin, who still approves by hand.
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->json('receipt_reading')->nullable();
            $table->string('receipt_reference')->nullable()->index(); // to find a receipt used twice
            $table->timestamp('receipt_read_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropIndex(['receipt_reference']);
            $table->dropColumn(['receipt_reading', 'receipt_reference', 'receipt_read_at']);
        });
    }
};
