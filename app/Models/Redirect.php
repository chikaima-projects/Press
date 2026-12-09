<?php

namespace App\Models;

use App\Services\Website\Redirects;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A redirect from an old URL path. Saved through App\Services\Website\Redirects,
 * which validates loops, chains and unsafe destinations.
 *
 * @property int $id
 * @property string $source_path
 * @property string $destination
 * @property int $status_code
 * @property bool $is_enabled
 * @property bool $automatic
 * @property int $hits
 * @property Carbon|null $last_hit_at
 * @property int|null $created_by
 * @property-read User|null $creator
 */
class Redirect extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'status_code' => 'integer',
        'is_enabled' => 'boolean',
        'automatic' => 'boolean',
        'hits' => 'integer',
        'last_hit_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // Any change, however it is made, refreshes the cached lookup table.
        static::saved(fn () => Redirects::flush());
        static::deleted(fn () => Redirects::flush());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isExternal(): bool
    {
        return ! str_starts_with($this->destination, '/');
    }
}
