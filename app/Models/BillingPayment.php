<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bank transfer or crypto payment for a plan, waiting for, or after, an
 * admin's review. Confirming it starts or renews the subscription.
 *
 * @property int $id
 * @property int $user_id
 * @property int $plan_id
 * @property int $plan_price_id
 * @property int|null $subscription_id
 * @property string $method bank|crypto|paystack
 * @property string $reference
 * @property int $amount minor units
 * @property string $currency
 * @property string $status awaiting|submitted|confirmed|rejected|canceled|expired
 * @property array<string, mixed>|null $instructions
 * @property string|null $payer_reference
 * @property string|null $payer_note
 * @property \Illuminate\Support\Carbon|null $expires_at
 * @property \Illuminate\Support\Carbon|null $submitted_at
 * @property int|null $reviewed_by
 * @property \Illuminate\Support\Carbon|null $reviewed_at
 * @property string|null $review_note
 */
class BillingPayment extends Model
{
    public const AWAITING = 'awaiting';

    public const SUBMITTED = 'submitted';

    public const CONFIRMED = 'confirmed';

    public const REJECTED = 'rejected';

    public const CANCELED = 'canceled';

    public const EXPIRED = 'expired';

    /** Still waiting on the member or on an admin. */
    public const OPEN = [self::AWAITING, self::SUBMITTED];

    public const STATUS_LABELS = [
        self::AWAITING => 'Awaiting payment',
        self::SUBMITTED => 'To review',
        self::CONFIRMED => 'Confirmed',
        self::REJECTED => 'Rejected',
        self::CANCELED => 'Canceled',
        self::EXPIRED => 'Expired',
    ];

    protected $fillable = [
        'user_id', 'plan_id', 'plan_price_id', 'subscription_id', 'method', 'reference', 'amount', 'currency', 'status',
        'instructions', 'payer_reference', 'payer_note', 'expires_at', 'submitted_at', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected $casts = [
        'amount' => 'integer',
        'instructions' => 'encrypted:array',
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<SubscriptionPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    /** @return BelongsTo<PlanPrice, $this> */
    public function price(): BelongsTo
    {
        return $this->belongsTo(PlanPrice::class, 'plan_price_id');
    }

    /** @return BelongsTo<CustomerSubscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(CustomerSubscription::class, 'subscription_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @param  Builder<self>  $query */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', self::OPEN);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function formattedAmount(): string
    {
        return number_format($this->amount / 100, 2).' '.$this->currency;
    }
}
