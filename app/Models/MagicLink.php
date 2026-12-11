<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One emailed sign-in: a hashed link token and a hashed short code, valid
 * once until expires_at. user_id is null for a pending sign-up; the account
 * is created from email and name when the code or link is used.
 *
 * @property int|null $user_id
 * @property string $email
 * @property string|null $name
 * @property string $code
 * @property string|null $otp
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $used_at
 */
class MagicLink extends Model
{
    protected $fillable = [
        'user_id',
        'email',
        'name',
        'code',
        'otp',
        'attempts',
        'expires_at',
        'used_at',
    ];

    protected $hidden = ['code', 'otp'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function isUsed(): bool
    {
        return ! is_null($this->used_at);
    }
}
