<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Someone who signed up through a newsletter form.
 *
 * @property int $id
 * @property string $email
 * @property string|null $name
 * @property string $status
 * @property int|null $form_id
 * @property string|null $consent_text
 * @property Carbon|null $consented_at
 * @property Carbon|null $confirmation_sent_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $unsubscribed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Form|null $form
 */
class NewsletterSubscriber extends Model
{
    public const PENDING = 'pending';

    public const SUBSCRIBED = 'subscribed';

    public const UNSUBSCRIBED = 'unsubscribed';

    public const STATUSES = [
        self::PENDING => 'Waiting to confirm',
        self::SUBSCRIBED => 'Subscribed',
        self::UNSUBSCRIBED => 'Unsubscribed',
    ];

    /** Days a confirmation link works. */
    public const CONFIRM_DAYS = 7;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function confirmUrl(): string
    {
        return URL::temporarySignedRoute('website.newsletter.confirm', now()->addDays(self::CONFIRM_DAYS), ['subscriber' => $this->getKey()]);
    }

    /**
     * A link that keeps working, for the footer of every newsletter email.
     */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('website.newsletter.unsubscribe', ['subscriber' => $this->getKey()]);
    }
}
