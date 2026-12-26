<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The account's country (ISO 3166 alpha-2), which decides its prices and currency. Set from the IP
        // address at sign-up ("ip"); only a platform admin can change it afterwards ("admin").
        Schema::table('users', function (Blueprint $table) {
            $table->char('country', 2)->nullable()->after('status')->index();
            $table->string('country_source', 10)->nullable()->after('country');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['country']);
            $table->dropColumn(['country', 'country_source']);
        });
    }
};
