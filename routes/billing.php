<?php

use App\Http\Controllers\Billing\PricingController;
use App\Http\Controllers\Billing\SubscriptionController;
use App\Http\Controllers\Billing\WebhookController;
use Illuminate\Support\Facades\Route;

/*
| New purchases are only offered while the billing module is switched on in
| Site Settings. Existing subscribers keep access to subscription management,
| and Stripe webhooks keep being processed, so turning the module off never
| leaves live subscriptions unmanageable or out of sync.
*/
Route::prefix('billing')->middleware('feature:billing')->group(function () {
    Route::get('pricing', [PricingController::class, 'show'])->name('pricing.show');
});

Route::middleware(['auth', 'verified', 'feature:billing'])->prefix('billing')->group(function () {
    Route::get('checkout', [PricingController::class, 'checkout'])->name('checkout.show');
    Route::post('subscribe', [PricingController::class, 'subscribe'])->name('subscribe');
});

Route::post('webhooks/stripe', [WebhookController::class, 'handleStripeWebhook'])->name('webhooks.stripe');

Route::middleware(['auth', 'verified'])->prefix('subscriptions')->group(function () {
    Route::get('/', [SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::get('{subscription}', [SubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('{subscription}/swap-plan', [SubscriptionController::class, 'swapPlan'])->name('subscriptions.swap-plan');
    Route::post('{subscription}/change-cycle', [SubscriptionController::class, 'changeBillingCycle'])->name('subscriptions.change-cycle');
    Route::post('{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');
    Route::post('{subscription}/resume', [SubscriptionController::class, 'resume'])->name('subscriptions.resume');
    Route::get('{subscription}/invoices', [SubscriptionController::class, 'invoices'])->name('subscriptions.invoices');
});
