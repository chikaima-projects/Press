<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * An immutable snapshot of the whole website design: theme, header, footer
 * and menus.
 *
 * @property int $id
 * @property int $version_number
 * @property array<string, mixed> $data
 * @property string $change_type
 * @property int|null $created_by
 * @property int|null $restored_from_id
 * @property \Illuminate\Support\Carbon|null $published_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property-read User|null $creator
 */
class DesignVersion extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = [
        'data' => 'array',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (DesignVersion $version): void {
            // Only the first publication time may be recorded afterwards.
            if (array_keys($version->getDirty()) !== ['published_at'] || $version->getOriginal('published_at') !== null) {
                throw new LogicException('Design versions are immutable.');
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
