<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Anysio's own receiving account, which customers pay their subscription invoices into. One row. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_details', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('company');
            $table->string('bank_name');
            $table->string('bank_account_name');
            $table->string('bank_account_no', 50);
            $table->string('qr_path')->nullable();
            $table->foreignUlid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_details');
    }
};
