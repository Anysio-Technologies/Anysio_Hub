<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrganisationController;
use App\Http\Middleware\EnsurePlatformAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'welcome'])->name('welcome');
Route::get('sso/logout', [HomeController::class, 'productLogout'])->name('sso.logout');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [HomeController::class, 'dashboard'])->name('dashboard');

    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('account', [AccountController::class, 'update'])->name('account.update');

    Route::get('company', [OrganisationController::class, 'edit'])->name('organisation.edit');
    Route::post('company', [OrganisationController::class, 'update'])->name('organisation.update');

    Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
    Route::get('billing/invoices/{invoice}', [BillingController::class, 'show'])->name('billing.invoices.show');
    Route::post('billing/invoices/{invoice}/pay', [BillingController::class, 'pay'])->middleware('throttle:10,1')->name('billing.invoices.pay');
    Route::post('billing/invoices/{invoice}/read-receipt', [BillingController::class, 'readReceipt'])->middleware('throttle:10,1')->name('billing.invoices.read-receipt');

    Route::prefix('admin')->name('admin.')->middleware(EnsurePlatformAdmin::class)->group(function () {
        Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/password-link', [Admin\UserController::class, 'sendPasswordLink'])->name('users.password-link');

        Route::resource('products', Admin\ProductController::class)->except(['show', 'destroy']);
        Route::get('products/{product}/plans/create', [Admin\PlanController::class, 'create'])->name('plans.create');
        Route::post('products/{product}/plans', [Admin\PlanController::class, 'store'])->name('plans.store');
        Route::get('plans/{plan}/edit', [Admin\PlanController::class, 'edit'])->name('plans.edit');
        Route::put('plans/{plan}', [Admin\PlanController::class, 'update'])->name('plans.update');

        Route::get('subscriptions', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('subscriptions/{subscription}', [Admin\SubscriptionController::class, 'edit'])->name('subscriptions.edit');
        Route::put('subscriptions/{subscription}', [Admin\SubscriptionController::class, 'update'])->name('subscriptions.update');
        Route::post('subscriptions/{subscription}/invoice', [Admin\SubscriptionController::class, 'issueInvoice'])->name('subscriptions.invoice');

        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}/proof', [Admin\PaymentController::class, 'proof'])->name('payments.proof');
        Route::post('payments/{payment}/approve', [Admin\PaymentController::class, 'approve'])->name('payments.approve');
        Route::post('payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->name('payments.reject');
        Route::post('invoices/{invoice}/payments', [Admin\PaymentController::class, 'record'])->name('invoices.payments.store');
        Route::post('invoices/{invoice}/void', [Admin\PaymentController::class, 'void'])->name('invoices.void');
    });
});

require __DIR__.'/auth.php';
