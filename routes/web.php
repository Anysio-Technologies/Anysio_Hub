<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddProductController;
use App\Http\Controllers\AdsTxtController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\PaymentQrController;
use App\Http\Middleware\EnsurePlatformAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'welcome'])->name('welcome');
Route::get('products/{product:key}', [HomeController::class, 'product'])->name('products.show');
Route::get('demo', [DemoController::class, 'create'])->name('demo.create');
Route::post('demo', [DemoController::class, 'start'])->name('demo.start');
Route::get('ads.txt', AdsTxtController::class)->name('ads.txt');
Route::get('payment-qr', PaymentQrController::class)->name('payment-details.qr');
Route::get('sso/logout', [HomeController::class, 'productLogout'])->name('sso.logout');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [HomeController::class, 'dashboard'])->name('dashboard');

    // An existing Anysio account adds another product with a package code.
    Route::get('products/{product:key}/add', [AddProductController::class, 'create'])->name('products.add');
    Route::post('products/{product:key}/add', [AddProductController::class, 'store'])->middleware('throttle:10,1')->name('products.add.store');

    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('account', [AccountController::class, 'update'])->name('account.update');

    // Company details live on the Profile page; the old address still works.
    Route::get('company', fn () => redirect()->to(route('account.edit').'#company'))->name('organisation.edit');
    Route::post('company', [OrganisationController::class, 'update'])->name('organisation.update');
    Route::post('company/ssm-read', [OrganisationController::class, 'readSsm'])->name('organisation.ssm.read');
    Route::get('company/ssm-cert', [OrganisationController::class, 'ssmCert'])->name('organisation.ssm.cert');


    Route::prefix('admin')->name('admin.')->middleware(EnsurePlatformAdmin::class)->group(function () {
        Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [Admin\UserController::class, 'create'])->name('users.create');
        Route::post('users', [Admin\UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}', [Admin\UserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::post('users/{user}/password-link', [Admin\UserController::class, 'sendPasswordLink'])->name('users.password-link');

        Route::resource('products', Admin\ProductController::class)->except(['show', 'destroy']);
        Route::get('products/{product}/plans/create', [Admin\PlanController::class, 'create'])->name('plans.create');
        Route::post('products/{product}/plans', [Admin\PlanController::class, 'store'])->name('plans.store');
        Route::get('plans/{plan}/edit', [Admin\PlanController::class, 'edit'])->name('plans.edit');
        Route::put('plans/{plan}', [Admin\PlanController::class, 'update'])->name('plans.update');
        Route::get('products/{product}/codes', [Admin\PlanCodeController::class, 'index'])->name('plan-codes.index');
        Route::post('products/{product}/codes', [Admin\PlanCodeController::class, 'store'])->name('plan-codes.store');
        Route::patch('codes/{planCode}', [Admin\PlanCodeController::class, 'update'])->name('plan-codes.update');

        Route::get('subscriptions', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('subscriptions/{subscription}', [Admin\SubscriptionController::class, 'edit'])->name('subscriptions.edit');
        Route::put('subscriptions/{subscription}', [Admin\SubscriptionController::class, 'update'])->name('subscriptions.update');
        Route::post('subscriptions/{subscription}/trial', [Admin\SubscriptionController::class, 'startTrial'])->name('subscriptions.trial');
        Route::post('subscriptions/{subscription}/invoice', [Admin\SubscriptionController::class, 'issueInvoice'])->name('subscriptions.invoice');

        Route::get('invoices', [Admin\InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/statement', [Admin\InvoiceController::class, 'statement'])->name('invoices.statement');
        Route::get('invoices/{invoice}/document', [Admin\InvoiceController::class, 'document'])->name('invoices.document');
        Route::get('payments/{payment}/receipt', [Admin\PaymentController::class, 'receipt'])->name('payments.receipt');
        Route::get('payment-details', [Admin\PaymentDetailController::class, 'edit'])->name('payment-details.edit');
        Route::put('payment-details', [Admin\PaymentDetailController::class, 'update'])->middleware('throttle:10,1')->name('payment-details.update');
        Route::get('payments', [Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}/proof', [Admin\PaymentController::class, 'proof'])->name('payments.proof');
        Route::post('payments/{payment}/approve', [Admin\PaymentController::class, 'approve'])->name('payments.approve');
        Route::post('payments/{payment}/reject', [Admin\PaymentController::class, 'reject'])->name('payments.reject');
        Route::post('invoices/{invoice}/payments', [Admin\PaymentController::class, 'record'])->name('invoices.payments.store');
        Route::post('invoices/{invoice}/void', [Admin\PaymentController::class, 'void'])->name('invoices.void');
    });
});

require __DIR__.'/auth.php';
