<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A website form. Fields are a validated list (App\Services\Forms\FormFields);
 * the version goes up whenever they change.
 *
 * @property int $id
 * @property string $name
 * @property string $kind
 * @property list<array<string, mixed>> $fields
 * @property int $version
 * @property string|null $submit_label
 * @property string|null $success_message
 * @property list<string>|null $notify_emails
 * @property bool $is_enabled
 * @property bool $use_captcha
 * @property int|null $retention_days
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 */
class Form extends Model
{
    public const KINDS = [
        'contact' => 'Contact',
        'enquiry' => 'Enquiry',
        'newsletter' => 'Newsletter sign-up',
    ];

    /** Days submissions are kept when the form does not say. */
    public const DEFAULT_RETENTION_DAYS = 365;

    protected $guarded = ['id', 'version', 'created_by'];

    /** @var array<string, mixed> */
    protected $attributes = ['version' => 1, 'is_enabled' => true, 'use_captcha' => false, 'kind' => 'contact'];

    protected function casts(): array
    {
        return [
            'fields' => 'array',
            'notify_emails' => 'array',
            'is_enabled' => 'boolean',
            'use_captcha' => 'boolean',
            'version' => 'integer',
            'retention_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $form): void {
            if ($form->isDirty('fields')) {
                $form->version = (int) $form->getOriginal('version', 1) + 1;
            }
        });
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function retentionDays(): int
    {
        return $this->retention_days ?? self::DEFAULT_RETENTION_DAYS;
    }
}
