<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paid add-ons switched on for one customer, such as PMS Smart Scan (keys from config hub.product_features).
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->json('features')->nullable()->after('extra_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('features'));
    }
};
