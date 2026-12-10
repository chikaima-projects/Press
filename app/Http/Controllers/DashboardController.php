<?php

namespace App\Http\Controllers;

use App\Models\AccountEvent;
use App\Models\BillingEvent;
use App\Models\BillingPayment;
use App\Models\Comment;
use App\Models\CustomerSubscription;
use App\Models\NewsletterSubscriber;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\Billing\PaymentGateways;
use App\Services\Billing\SubscriptionService;
use App\Support\Features;
use App\Support\UserAgent;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The member dashboard: a summary of the member's account (figures, their
 * plan, the devices they are signed in on) and what has happened on it lately.
 */
class DashboardController extends Controller
{
    /** Items in the activity list. */
    private const ACTIVITY_ITEMS = 15;

    public function __invoke(Request $request, SubscriptionService $subscriptions, PaymentGateways $gateways): Response
    {
        /** @var User $user */
        $user = $request->user();
        $subscription = Features::billing() ? $subscriptions->getCurrentSubscriptionForDisplay($user) : null;
        $subscription?->loadMissing('plan');

        return Inertia::render('dashboard', [
            'subscription' => $subscription ? $this->summary($subscription, $gateways) : null,
            'paymentsAvailable' => Features::billing() && $gateways->any(),
            'stats' => $this->stats($user),
            'activity' => $this->activity($user),
            'devices' => $this->devices($request, $user),
            'comments' => $this->comments($user),
        ]);
    }

    /**
     * The member's latest comments and where each stands, while comments are on
     * (or once they have written any).
     *
     * @return array{total: int, waiting: int, items: list<array<string, mixed>>}|null
     */
    private function comments(User $user): ?array
    {
        $query = Comment::query()->where('user_id', $user->getKey());
        $total = (clone $query)->count();

        if ($total === 0 && ! (Features::enabled(Features::BLOG) && Features::enabled(Features::COMMENTS))) {
            return null;
        }

        return [
            'total' => $total,
            'waiting' => (clone $query)->pending()->count(),
            'items' => $query->with('post')->latest()->limit(5)->get()->map(fn (Comment $comment) => [
                'id' => $comment->getKey(),
                'body' => Str::limit($comment->body, 140),
                'status' => $comment->status->value,
                'at' => $comment->created_at->toIso8601String(),
                'post_title' => $comment->post?->draft_title,
                'url' => $comment->post?->isLive() && ! $comment->post->trashed() && $comment->isApproved()
                    ? route('blog.show', ['slug' => $comment->post->published_slug]).'#comments'
                    : null,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stats(User $user): array
    {
        $since = now()->subDays(30);
        $events = fn (string $type) => AccountEvent::query()->where('user_id', $user->id)->where('type', $type);
        // The newest sign-in is usually this one: show the one before it.
        $previous = $events(AccountEvent::SIGNED_IN)->latest('created_at')->latest('id')->skip(1)->first();

        return [
            'member_since' => $user->created_at?->toIso8601String(),
            'email_verified' => $user->email_verified_at !== null,
            'two_factor' => Setting::getBooleanValue('features.enable_two_factor_auth', false)
                ? $user->two_factor_confirmed_at !== null
                : null,
            'sign_ins' => $events(AccountEvent::SIGNED_IN)->where('created_at', '>=', $since)->count(),
            'failed_sign_ins' => $events(AccountEvent::SIGN_IN_FAILED)->where('created_at', '>=', $since)->count(),
            'previous_sign_in' => $previous === null ? null : [
                'at' => $previous->created_at?->toIso8601String(),
                'device' => UserAgent::describe($previous->user_agent),
            ],
            'payments' => Features::billing()
                ? BillingPayment::query()->where('user_id', $user->id)->where('status', BillingPayment::CONFIRMED)->count()
                    + BillingEvent::query()->where('user_id', $user->id)->where('event_type', 'payment.succeeded')->count()
                : null,
            'newsletter' => Features::enabled(Features::NEWSLETTER)
                ? (NewsletterSubscriber::query()->where('email', $user->email)->value('status') ?? 'none')
                : null,
        ];
    }

    /**
     * Account, payment and subscription events, newest first.
     *
     * @return list<array<string, mixed>>
     */
    private function activity(User $user): array
    {
        $items = AccountEvent::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->limit(self::ACTIVITY_ITEMS)
            ->get()
            ->map(fn (AccountEvent $event): ?array => $this->accountItem($event));

        if (Features::billing()) {
            $items = $items->concat($this->billingItems($user));
        }

        return $items
            ->filter()
            ->sortByDesc('at')
            ->take(self::ACTIVITY_ITEMS)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function accountItem(AccountEvent $event): ?array
    {
        $device = UserAgent::describe($event->user_agent);
        $changed = (array) data_get($event->properties, 'changed', []);

        [$title, $tone, $detail] = match ($event->type) {
            AccountEvent::SIGNED_IN => ['Signed in', 'sky', $device],
            AccountEvent::SIGN_IN_FAILED => ['Failed sign-in attempt', 'rose', 'From '.$device],
            AccountEvent::PASSWORD_CHANGED => ['Password changed', 'violet', 'Other devices were signed out'],
            AccountEvent::PASSWORD_RESET => ['Password reset', 'violet', 'With a link sent by email'],
            AccountEvent::PROFILE_UPDATED => [match (true) {
                in_array('email', $changed, true) && in_array('name', $changed, true) => 'Name and email address changed',
                in_array('email', $changed, true) => 'Email address changed',
                default => 'Name changed',
            }, 'sky', null],
            AccountEvent::EMAIL_VERIFIED => ['Email address verified', 'emerald', null],
            AccountEvent::TWO_FACTOR_ON => ['Two-factor authentication turned on', 'emerald', null],
            AccountEvent::TWO_FACTOR_OFF => ['Two-factor authentication turned off', 'amber', null],
            AccountEvent::RECOVERY_CODES_NEW => ['New recovery codes made', 'amber', 'The old codes no longer work'],
            AccountEvent::RECOVERY_CODE_USED => ['Signed in with a recovery code', 'amber', $device],
            default => [null, 'slate', null],
        };

        if ($title === null) {
            return null;
        }

        return $this->item('account-'.$event->id, $event->type, $title, $tone, $event->created_at, $detail, ip: $event->ip_address);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function billingItems(User $user): Collection
    {
        $plans = SubscriptionPlan::query()->pluck('name', 'id');

        $payments = BillingPayment::query()
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->limit(self::ACTIVITY_ITEMS)
            ->get()
            ->map(function (BillingPayment $payment) use ($plans): array {
                [$title, $tone] = match ($payment->status) {
                    BillingPayment::AWAITING => ['Payment started', 'slate'],
                    BillingPayment::SUBMITTED => ['Payment sent for review', 'amber'],
                    BillingPayment::CONFIRMED => ['Payment confirmed', 'emerald'],
                    BillingPayment::REJECTED => ['Payment not accepted', 'rose'],
                    BillingPayment::EXPIRED => ['Payment expired', 'slate'],
                    default => ['Payment canceled', 'slate'],
                };

                return $this->item(
                    'payment-'.$payment->id,
                    'payment',
                    $title,
                    $tone,
                    $payment->reviewed_at ?? $payment->submitted_at ?? $payment->created_at,
                    $plans[$payment->plan_id] ?? null,
                    amount: ['value' => $payment->amount, 'currency' => $payment->currency],
                );
            });

        $events = BillingEvent::query()
            ->where('user_id', $user->id)
            ->whereIn('event_type', ['payment.succeeded', 'payment.failed', 'subscription.deleted', 'trial.will_end'])
            ->latest('created_at')
            ->limit(self::ACTIVITY_ITEMS)
            ->get()
            ->map(function (BillingEvent $event): array {
                // Webhooks store an already-encoded string in this JSON column: decode until it is an array.
                $payload = json_decode((string) $event->getRawOriginal('payload'), true);
                $payload = is_string($payload) ? json_decode($payload, true) : $payload;
                $amount = fn (string $key): ?array => is_numeric(data_get($payload, $key))
                    ? ['value' => (int) data_get($payload, $key), 'currency' => strtoupper((string) data_get($payload, 'currency', ''))]
                    : null;
                $key = 'event-'.$event->id;

                return match ($event->event_type) {
                    'payment.succeeded' => $this->item($key, 'payment', 'Payment received', 'emerald', $event->created_at, null, amount: $amount('amount_paid')),
                    'payment.failed' => $this->item($key, 'payment', 'Payment failed', 'rose', $event->created_at, 'Update your payment details to keep your plan', amount: $amount('amount_due')),
                    'trial.will_end' => $this->item($key, 'subscription', 'Free trial ending soon', 'amber', $event->created_at, null),
                    default => $this->item($key, 'subscription', 'Subscription ended', 'slate', $event->created_at, null),
                };
            });

        $subscriptions = CustomerSubscription::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->flatMap(fn (CustomerSubscription $subscription): array => array_values(array_filter([
                $this->item('subscription-'.$subscription->id, 'subscription', 'Subscribed to '.($plans[$subscription->plan_id] ?? 'a plan'), 'indigo', $subscription->created_at, null),
                $subscription->canceled_at
                    ? $this->item('canceled-'.$subscription->id, 'subscription', 'Subscription canceled', 'slate', $subscription->canceled_at, $plans[$subscription->plan_id] ?? null)
                    : null,
            ])));

        return $payments->concat($events)->concat($subscriptions);
    }

    /**
     * @param  array{value: int, currency: string}|null  $amount
     * @return array<string, mixed>
     */
    private function item(string $key, string $kind, string $title, string $tone, ?CarbonInterface $at, ?string $detail, ?string $ip = null, ?array $amount = null): array
    {
        return [
            'key' => $key,
            'kind' => $kind,
            'title' => $title,
            'tone' => $tone,
            'detail' => $detail,
            'ip' => $ip,
            'amount' => $amount,
            'at' => $at?->toIso8601String(),
        ];
    }

    /**
     * Browsers the member is signed in on, this one first. Needs database sessions.
     *
     * @return list<array<string, mixed>>|null
     */
    private function devices(Request $request, User $user): ?array
    {
        if (config('session.driver') !== 'database') {
            return null;
        }

        $current = $request->session()->getId();

        return DB::connection(config('session.connection'))
            ->table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->limit(5)
            ->get(['id', 'ip_address', 'user_agent', 'last_activity'])
            ->map(fn (object $session): array => [
                'current' => $session->id === $current,
                'name' => UserAgent::describe($session->user_agent),
                'mobile' => UserAgent::isMobile($session->user_agent),
                'ip' => $session->ip_address,
                'last_active' => Carbon::createFromTimestamp((int) $session->last_activity)->toIso8601String(),
            ])
            ->sortByDesc('current')
            ->values()
            ->all();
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
