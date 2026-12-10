<?php

namespace App\Models;

use App\Services\FireImageUpdatedEvent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Stores encrypted application settings with cached lookups.
 */
class Setting extends Model
{
    use FireImageUpdatedEvent, HasFactory;

    protected $table = 'settings';

    /** Cached in place of a setting that does not exist. */
    private const MISSING = "\0cp-missing-setting";

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'type' => 'string',
        'value' => 'encrypted', // auto decrypt/encrypt
    ];

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            $setting->forgetCachedValues();
        });

        static::deleted(function (self $setting): void {
            $setting->forgetCachedValues();
        });
    }

    /**
     * Retrieve a setting value by its key, using cache and a fallback default.
     *
     * @param  string  $key  The setting key.
     * @param  mixed|null  $default  The default value to return if not found.
     * @return mixed
     */
    public static function getValue(string $key, $default = null)
    {
        // Memoised for the rest of the request (and reset between requests
        // and queued jobs), so a value read many times costs one cache read.
        // A missing setting is cached too, or it would cost a query every time.
        $value = Cache::memo()->remember("setting.{$key}", 3600, function () use ($key) {
            return static::where('key', $key)->value('value') ?? self::MISSING;
        });

        return $value === self::MISSING ? $default : $value;
    }

    /**
     * Retrieve a setting value as a boolean, using cache and a fallback default.
     *
     * @param  string  $key  The setting key.
     * @param  mixed|null  $default  The default value to use if not found.
     */
    public static function getBooleanValue(string $key, $default = false): bool
    {
        return filter_var(
            static::getValue($key, $default),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    public function forgetCachedValues(): void
    {
        $keys = array_filter([
            $this->key,
            $this->getOriginal('key'),
        ]);

        // Again after the commit, so a request in between cannot re-cache the old value.
        foreach (array_unique($keys) as $key) {
            Cache::memo()->forget("setting.{$key}");
            DB::afterCommit(fn () => Cache::memo()->forget("setting.{$key}"));
        }
    }
}
