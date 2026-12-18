<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\DocumentTemplateController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Middleware\AuthenticateProduct;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:120,1')->group(function () {
    // Token from a person signing in to a product.
    Route::get('me', MeController::class)->middleware('auth:api')->name('api.me');

    // Token a product gets for itself (client credentials).
    Route::middleware(AuthenticateProduct::using('accounts'))->group(function () {
        Route::post('accounts/register', [AccountController::class, 'register'])->middleware('throttle:20,1')->name('api.accounts.register');
        Route::post('accounts/invite',[AccountController::class, 'invite'])->name('api.accounts.invite');
        Route::get('accounts/{user}', [AccountController::class, 'show'])->name('api.accounts.show');
        Route::get('accounts/{user}/subscription', [AccountController::class, 'subscription'])->name('api.accounts.subscription');
        Route::get('accounts/{user}/plans', [AccountController::class, 'plans'])->name('api.accounts.plans');
        Route::post('accounts/{user}/subscription/plan', [AccountController::class, 'choosePlan'])->middleware('throttle:20,1')->name('api.accounts.subscription.plan');
        Route::post('accounts/{user}/invoices/{invoice}/payments', [AccountController::class, 'submitPayment'])->middleware('throttle:20,1')->name('api.accounts.invoices.payments');
        Route::put('document-templates', [DocumentTemplateController::class, 'sync'])->middleware('throttle:20,1')->name('api.document-templates.sync');
        Route::get('organisations/{organisation}', [AccountController::class, 'organisation'])->name('api.organisations.show');
    });
});
