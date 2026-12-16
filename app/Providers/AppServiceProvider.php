<?php

namespace App\Providers;

use App\Models\OAuthClient;
use App\Models\Organisation;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Observers\AccountChangeObserver;
use App\Policies\SubscriptionInvoicePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Passport::$validateKeyPermissions = (bool) config('passport.validate_key_permissions', true);
        Passport::useClientModel(OAuthClient::class);
        Passport::tokensCan(['accounts' => 'Invite and read Anysio accounts for this product']);
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::authorizationView('auth.oauth-authorize');

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        Gate::policy(SubscriptionInvoice::class, SubscriptionInvoicePolicy::class);

        User::observe(AccountChangeObserver::class);
        Organisation::observe(AccountChangeObserver::class);
        Subscription::observe(AccountChangeObserver::class);
        SubscriptionInvoice::observe(AccountChangeObserver::class);
        SubscriptionPayment::observe(AccountChangeObserver::class);
    }
}
