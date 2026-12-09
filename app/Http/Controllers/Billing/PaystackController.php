<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\CustomerSubscription;
use App\Models\PlanPrice;
use App\Models\SubscriptionPlan;
use App\Services\Billing\Paystack\PaystackBilling;
use App\Services\Billing\Paystack\PaystackClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Paystack checkout (redirect to Paystack and back) and webhooks.
 */
class PaystackController extends Controller
{
    public function __construct(private readonly PaystackBilling $billing) {}

    public function initialize(Request $request): JsonResponse
    {
        $this->authorize('create', CustomerSubscription::class);

        $validated = $request->validate([
            'plan_id' => ['required', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'interval' => ['required', 'in:monthly,annually'],
            'renew' => ['nullable', 'integer'],
        ]);

        $plan = SubscriptionPlan::active()->findOrFail($validated['plan_id']);
        $price = PlanPrice::query()->where('plan_id', $plan->id)->where('interval', $validated['interval'])->where('is_active', true)->firstOrFail();

        try {
            $renewing = isset($validated['renew'])
                ? CustomerSubscription::query()->where('user_id', $request->user()->id)->findOrFail((int) $validated['renew'])
                : null;

            $url = $this->billing->initialize($request->user(), $plan, $price, route('billing.paystack.callback'), $renewing);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::warning('Paystack checkout failed', ['user_id' => $request->user()->id, 'plan_id' => $plan->id, 'error' => $e->getMessage()]);

            return response()->json(['success' => false, 'error' => 'We could not start the payment right now. Please try again.'], 422);
        }

        return response()->json(['success' => true, 'redirect' => $url]);
    }

    /**
     * Paystack sends the member back here with ?reference=… after paying.
     */
    public function callback(Request $request): RedirectResponse
    {
        $reference = (string) $request->query('reference', $request->query('trxref', ''));

        if (preg_match('/^[A-Za-z0-9_-]{6,100}$/', $reference) !== 1) {
            return redirect()->route('pricing.show')->with('error', 'The payment reference is missing.');
        }

        try {
            $subscription = $this->billing->complete($request->user(), $reference);
        } catch (\Throwable $e) {
            Log::warning('Paystack payment could not be confirmed', ['user_id' => $request->user()->id, 'reference' => $reference, 'error' => $e->getMessage()]);

            return redirect()->route('pricing.show')->with('error', 'We could not confirm your payment. If you were charged, your subscription will appear shortly.');
        }

        return redirect()->route('subscriptions.show', $subscription)->with('status', 'Your subscription is active. Thank you!');
    }

    public function webhook(Request $request, PaystackClient $client): JsonResponse
    {
        $payload = $request->getContent();

        if (! $client->validSignature($payload, $request->header('X-Paystack-Signature'))) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $event = json_decode($payload, true);

        if (! is_array($event) || ! is_string($event['event'] ?? null)) {
            return response()->json(['error' => 'Malformed payload'], 400);
        }

        try {
            $this->billing->handleWebhook($event, $payload);
        } catch (\Throwable $e) {
            Log::warning('Paystack webhook failed', ['event' => $event['event'], 'error' => $e->getMessage()]);

            return response()->json(['error' => 'Webhook could not be processed.'], 422);
        }

        return response()->json(['success' => true]);
    }
}
