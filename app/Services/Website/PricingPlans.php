<?php

namespace App\Services\Website;

use App\Models\PlanFeature;
use App\Models\PlanPrice;
use App\Models\SubscriptionPlan;
use App\Services\Billing\PaymentGateways;
use App\Support\Features;
use App\Support\SafeUrl;

/**
 * Plans for the Pricing table block, read from Billing when the page is
 * shown so content never holds a copy of a price. Nothing while billing is
 * turned off.
 */
class PricingPlans
{
    public function __construct(private readonly PaymentGateways $gateways) {}

    /**
     * @param  array<string, mixed>  $data  The block's validated data.
     * @return array<string, mixed>|null
     */
    public function forBlock(array $data): ?array
    {
        if (! Features::billing()) {
            return null;
        }

        $ids = array_map('intval', (array) ($data['plan_ids'] ?? []));

        $plans = SubscriptionPlan::query()
            ->active()
            ->ordered()
            ->with(['prices' => fn ($q) => $q->where('is_active', true), 'features'])
            ->when($ids !== [], fn ($q) => $q->whereKey($ids))
            ->get();

        if ($ids !== []) {
            $order = array_flip($ids);
            $plans = $plans->sortBy(fn (SubscriptionPlan $plan) => $order[$plan->getKey()])->values();
        }

        $plans = $plans->filter(fn (SubscriptionPlan $plan) => $plan->isContactPlan() || $plan->prices->isNotEmpty());

        if ($plans->isEmpty()) {
            return null;
        }

        $intervals = $plans->flatMap(fn (SubscriptionPlan $plan) => $plan->prices->pluck('interval'))->unique()->values()->all();

        return [
            'heading' => $data['heading'],
            'intro' => $data['intro'],
            'interval' => in_array($data['interval'], $intervals, true) ? $data['interval'] : ($intervals[0] ?? 'monthly'),
            'intervals' => array_values(array_intersect(['monthly', 'annually'], $intervals)),
            'currency' => $this->gateways->currency(),
            'payments_available' => $this->gateways->forCheckout() !== [],
            'checkout_url' => route('checkout.show', [], false),
            'plans' => $plans->map(fn (SubscriptionPlan $plan) => [
                'id' => $plan->getKey(),
                'name' => $plan->name,
                'description' => $plan->description,
                'popular' => $plan->is_most_popular,
                'contact' => $plan->isContactPlan() ? [
                    'label' => $plan->contact_button_text ?: __('Contact us'),
                    'url' => SafeUrl::isSafe((string) $plan->contact_url) ? (string) $plan->contact_url : null,
                ] : null,
                'prices' => $plan->prices->mapWithKeys(fn (PlanPrice $price) => [$price->interval => [
                    'amount' => $price->amount,
                    'trial_days' => $price->hasFreeTrial() ? $price->trial_days : null,
                ]])->all(),
                'features' => $data['show_features'] ? $plan->features->map(fn (PlanFeature $feature) => [
                    'name' => $feature->feature_name,
                    'value' => in_array($feature->value, [null, 'true', '1'], true) ? null : (string) $feature->value,
                    'included' => $feature->value !== 'false',
                ])->values()->all() : [],
            ])->values()->all(),
        ];
    }
}
