<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\DocumentTemplateController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PaymentDetailController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Middleware\AuthenticateProduct;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:120,1')->group(function () {
    // Token from a person signing in to a product.
    Route::get('me', MeController::class)->middleware('auth:api')->name('api.me');

    // Token a product gets for itself (client credentials).
    Route::middleware(AuthenticateProduct::using('accounts'))->group(function () {
        Route::post('accounts/register', [AccountController::class, 'register'])->middleware('throttle:20,1')->name('api.accounts.register');
        Route::post('accounts/invite',[AccountController::class, 'invite'])->name('api.accounts.invite');
        Route::post('accounts/prepare', [AccountController::class, 'prepare'])->name('api.accounts.prepare');
        Route::get('accounts/{user}', [AccountController::class, 'show'])->name('api.accounts.show');
        Route::get('accounts/{user}/subscription', [AccountController::class, 'subscription'])->name('api.accounts.subscription');
        Route::get('accounts/{user}/subscriptions', [SubscriptionController::class, 'index'])->name('api.accounts.subscriptions.index');
        Route::post('accounts/{user}/subscriptions', [SubscriptionController::class, 'store'])->middleware('throttle:20,1')->name('api.accounts.subscriptions.store');
        Route::patch('accounts/{user}/subscriptions/{subscription}', [SubscriptionController::class, 'update'])->name('api.accounts.subscriptions.update');
        Route::post('accounts/{user}/subscriptions/{subscription}/trial-claims', [SubscriptionController::class, 'claimTrial'])->name('api.accounts.subscriptions.trial-claims');
        Route::post('accounts/{user}/subscriptions/{subscription}/invoice', [SubscriptionController::class, 'payEarly'])->name('api.accounts.subscriptions.invoice');
        Route::get('accounts/{user}/invoices', [SubscriptionController::class, 'invoices'])->name('api.accounts.invoices.index');
        Route::get('accounts/{user}/invoices/{invoice}/document', [SubscriptionController::class, 'invoiceDocument'])->name('api.accounts.invoices.document');
        Route::get('payment-details', PaymentDetailController::class)->name('api.payment-details.show');
        Route::get('plan-codes/{code}', [SubscriptionController::class, 'preview'])->middleware('throttle:30,1')->name('api.plan-codes.show');
        Route::get('accounts/{user}/plans', [AccountController::class, 'plans'])->name('api.accounts.plans');
        Route::post('accounts/{user}/subscription/plan', [AccountController::class, 'choosePlan'])->middleware('throttle:20,1')->name('api.accounts.subscription.plan');
        Route::post('accounts/{user}/invoices/{invoice}/payments', [AccountController::class, 'submitPayment'])->middleware('throttle:20,1')->name('api.accounts.invoices.payments');
        Route::put('document-templates', [DocumentTemplateController::class, 'sync'])->middleware('throttle:20,1')->name('api.document-templates.sync');
        Route::get('organisations/{organisation}', [AccountController::class, 'organisation'])->name('api.organisations.show');
    });
});
