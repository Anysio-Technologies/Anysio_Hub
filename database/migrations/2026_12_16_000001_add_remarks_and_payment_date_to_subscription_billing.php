<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Invoice remarks (the void reason), as Anysio PMS shows them in its invoice list.
        Schema::table('subscription_invoices', function (Blueprint $table) {
            $table->text('remarks')->nullable()->after('status');
        });
        // The day the money was received, which an admin enters when recording a payment.
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->date('payment_date')->nullable()->after('reference');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', fn (Blueprint $table) => $table->dropColumn('payment_date'));
        Schema::table('subscription_invoices', fn (Blueprint $table) => $table->dropColumn('remarks'));
    }
};
