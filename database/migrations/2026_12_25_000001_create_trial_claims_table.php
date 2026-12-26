<?php

use App\Support\TrialIdentifier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * One free trial per business, not per account: remembers what each account used (its mailbox, a website
 * address, phone numbers...) so a new account can't start the free month again with the same business.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trial_claims', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('product_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            // HMAC of the value (TrialIdentifier): enough to compare, without storing phone numbers or emails.
            $table->char('value_hash', 64);
            // Who used it first. Kept without them when the account or subscription is deleted.
            $table->foreignUlid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['product_id', 'type', 'value_hash']);
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            // null = checked automatically, refused = the business had its trial already, allowed = an admin made an exception.
            $table->string('trial_check', 20)->nullable()->after('trial_ends_at');
        });

        // Accounts that already had their free trial.
        DB::table('subscriptions')->join('users', 'users.id', '=', 'subscriptions.user_id')
            ->whereNotNull('subscriptions.trial_ends_at')->orderBy('subscriptions.id')
            ->select('subscriptions.id', 'subscriptions.product_id', 'subscriptions.user_id', 'users.email')
            ->each(function (object $row) {
                $hash = TrialIdentifier::hash(TrialIdentifier::ACCOUNT_EMAIL, $row->email);
                if ($hash !== null) {
                    DB::table('trial_claims')->insertOrIgnore([
                        'id' => strtolower((string) Str::ulid()), 'product_id' => $row->product_id,
                        'type' => TrialIdentifier::ACCOUNT_EMAIL, 'value_hash' => $hash,
                        'user_id' => $row->user_id, 'subscription_id' => $row->id,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('trial_check'));
        Schema::dropIfExists('trial_claims');
    }
};
