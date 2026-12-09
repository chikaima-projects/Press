<?php

namespace App\Http\Controllers;

use App\Models\CustomerSubscription;
use App\Models\SubscriptionPlan;
use App\Services\Billing\PaymentGateways;
use App\Services\Billing\SubscriptionService;
use App\Support\Features;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The member dashboard: the member's current plan, with the actions that
 * matter (choose a plan, manage, cancel), and their account.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, SubscriptionService $subscriptions, PaymentGateways $gateways): Response
    {
        $subscription = Features::billing() ? $subscriptions->getCurrentSubscriptionForDisplay($request->user()) : null;
        $subscription?->loadMissing('plan');

        return Inertia::render('dashboard', [
            'subscription' => $subscription ? $this->summary($subscription, $gateways) : null,
            'paymentsAvailable' => Features::billing() && $gateways->any(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(CustomerSubscription $subscription, PaymentGateways $gateways): array
    {
        $provider = (string) data_get($subscription->metadata, 'provider', 'stripe');
        $endsAtPeriodEnd = (bool) data_get($subscription->metadata, 'cancel_at_period_end', false);

        return [
            'id' => $subscription->id,
            'plan' => SubscriptionPlan::query()->whereKey($subscription->plan_id)->value('name'),
            'status' => $subscription->status,
            'interval' => $subscription->interval,
            'amount' => (int) $subscription->amount,
            'currency' => (string) data_get($subscription->metadata, 'currency', $gateways->currency()),
            'provider' => $provider,
            'period_end' => $subscription->current_period_end->toIso8601String(),
            'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
            'ends_at_period_end' => $endsAtPeriodEnd,
            'can_cancel' => ! $endsAtPeriodEnd && $provider !== 'free' && (bool) request()->user()?->can('cancel', $subscription),
        ];
    }
}
