<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One thing that happened on a member's account, for their own activity list.
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property array<string, mixed>|null $properties
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 */
class AccountEvent extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /** Days an event is kept. */
    public const KEEP_DAYS = 90;

    public const SIGNED_IN = 'signed_in';

    public const SIGN_IN_FAILED = 'sign_in_failed';

    public const PASSWORD_CHANGED = 'password_changed';

    public const PASSWORD_RESET = 'password_reset';

    public const PROFILE_UPDATED = 'profile_updated';

    public const EMAIL_VERIFIED = 'email_verified';

    public const TWO_FACTOR_ON = 'two_factor_on';

    public const TWO_FACTOR_OFF = 'two_factor_off';

    public const RECOVERY_CODES_NEW = 'recovery_codes_new';

    public const RECOVERY_CODE_USED = 'recovery_code_used';

    protected $fillable = ['user_id', 'type', 'properties', 'ip_address', 'user_agent'];

    protected $casts = [
        'properties' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }
}
