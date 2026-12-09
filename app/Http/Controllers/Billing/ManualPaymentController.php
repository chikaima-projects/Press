<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\BillingPayment;
use App\Models\CustomerSubscription;
use App\Models\PlanPrice;
use App\Models\SubscriptionPlan;
use App\Services\Billing\ManualPaymentMethods;
use App\Services\Billing\ManualPayments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Members paying by bank transfer or crypto: request the details, say the
 * money was sent, or cancel the request.
 */
class ManualPaymentController extends Controller
{
    public function __construct(private readonly ManualPayments $payments) {}

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', CustomerSubscription::class);

        $validated = $request->validate([
            'plan_id' => ['required', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'interval' => ['required', 'in:monthly,annually'],
            'method' => ['required', Rule::in(array_keys(ManualPaymentMethods::LABELS))],
            'renew' => ['nullable', 'integer'],
        ]);

        $plan = SubscriptionPlan::active()->findOrFail($validated['plan_id']);
        $price = PlanPrice::query()->where('plan_id', $plan->id)->where('interval', $validated['interval'])->where('is_active', true)->firstOrFail();
        $renewing = isset($validated['renew'])
            ? CustomerSubscription::query()->where('user_id', $request->user()->id)->findOrFail((int) $validated['renew'])
            : null;

        try {
            $payment = $this->payments->create($request->user(), $price, $validated['method'], $renewing);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('billing.payments.show', $payment);
    }

    public function show(Request $request, BillingPayment $payment): Response
    {
        $this->authorize('view', $payment);

        $payment->loadMissing(['plan', 'price']);

        return Inertia::render('Billing/ManualPayment', [
            'payment' => [
                'id' => $payment->id,
                'reference' => $payment->reference,
                'method' => $payment->method,
                'method_label' => ManualPaymentMethods::LABELS[$payment->method] ?? ucfirst($payment->method),
                'status' => $payment->status,
                'status_label' => BillingPayment::STATUS_LABELS[$payment->status] ?? $payment->status,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'plan' => $payment->plan?->name,
                'interval' => $payment->price?->interval,
                'renewal' => $payment->subscription_id !== null,
                'instructions' => $payment->isOpen() ? $payment->instructions : null,
                'payer_reference' => $payment->payer_reference,
                'payer_note' => $payment->payer_note,
                'expires_at' => $payment->expires_at?->toIso8601String(),
                'submitted_at' => $payment->submitted_at?->toIso8601String(),
                'review_note' => in_array($payment->status, [BillingPayment::REJECTED, BillingPayment::CONFIRMED], true) ? $payment->review_note : null,
                'subscription_url' => $payment->subscription_id && $payment->status === BillingPayment::CONFIRMED ? route('subscriptions.show', $payment->subscription_id) : null,
            ],
        ]);
    }

    public function sent(Request $request, BillingPayment $payment): RedirectResponse
    {
        $this->authorize('view', $payment);

        $validated = $request->validate([
            'payer_reference' => ['required', 'string', 'max:200'],
            'payer_note' => ['nullable', 'string', 'max:1000'],
        ], [], ['payer_reference' => $payment->method === ManualPaymentMethods::CRYPTO ? 'transaction hash' : 'transfer reference']);

        try {
            $this->payments->markSent($request->user(), $payment, $validated['payer_reference'], $validated['payer_note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Thanks. We will confirm your payment shortly and email you.');
    }

    public function cancel(Request $request, BillingPayment $payment): RedirectResponse
    {
        $this->authorize('view', $payment);

        try {
            $this->payments->cancel($request->user(), $payment);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('pricing.show')->with('status', 'Payment request canceled.');
    }
}
