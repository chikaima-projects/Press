<?php

use App\Http\Controllers\Billing\ManualPaymentController;
use App\Http\Controllers\Billing\PaystackController;
use App\Http\Controllers\Billing\PricingController;
use App\Http\Controllers\Billing\SubscriptionController;
use App\Http\Controllers\Billing\WebhookController;
use Illuminate\Support\Facades\Route;

/*
| New purchases are only offered while the billing module is switched on in
| Site Settings. Existing subscribers keep access to subscription management,
| and gateway webhooks keep being processed, so turning the module off never
| leaves live subscriptions unmanageable or out of sync.
*/
Route::prefix('billing')->middleware('feature:billing')->group(function () {
    Route::get('pricing', [PricingController::class, 'show'])->name('pricing.show');
});

Route::middleware(['auth', 'members', 'verified', 'feature:billing'])->prefix('billing')->group(function () {
    Route::get('checkout', [PricingController::class, 'checkout'])->name('checkout.show');
    Route::post('subscribe', [PricingController::class, 'subscribe'])->name('subscribe');
    Route::post('paystack/initialize', [PaystackController::class, 'initialize'])->middleware('throttle:10,1')->name('billing.paystack.initialize');
    Route::get('paystack/callback', [PaystackController::class, 'callback'])->name('billing.paystack.callback');
    Route::post('manual', [ManualPaymentController::class, 'store'])->middleware('throttle:10,1')->name('billing.payments.store');
});

// A member's bank or crypto payment stays reachable if billing is switched
// off later, so open requests can still be followed up.
Route::middleware(['auth', 'members', 'verified'])->prefix('billing/payments')->group(function () {
    Route::get('{payment}', [ManualPaymentController::class, 'show'])->name('billing.payments.show');
    Route::post('{payment}/sent', [ManualPaymentController::class, 'sent'])->middleware('throttle:10,1')->name('billing.payments.sent');
    Route::post('{payment}/cancel', [ManualPaymentController::class, 'cancel'])->name('billing.payments.cancel');
});

Route::post('webhooks/stripe', [WebhookController::class, 'handleStripeWebhook'])->name('webhooks.stripe');
Route::post('webhooks/paystack', [PaystackController::class, 'webhook'])->name('webhooks.paystack');

Route::middleware(['auth', 'members', 'verified'])->prefix('subscriptions')->group(function () {
    Route::get('/', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('{subscription}/swap-plan', [SubscriptionController::class, 'swapPlan'])->name('subscriptions.swap-plan');
    Route::post('{subscription}/change-cycle', [SubscriptionController::class, 'changeBillingCycle'])->name('subscriptions.change-cycle');
    Route::post('{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::post('{subscription}/resume', [SubscriptionController::class, 'resume'])->name('subscriptions.resume');
    Route::get('{subscription}/invoices', [SubscriptionController::class, 'invoices'])->name('subscriptions.invoices');
});
