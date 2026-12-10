<?php

namespace App\Services\Website;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cached public website data (sitemap, feed) under one "website version"
 * stamp. Anything that changes what visitors see bumps the stamp, so every
 * cached entry is replaced at once without needing cache tags; old entries
 * simply expire.
 */
class PublicCache
{
    public const VERSION_KEY = 'website:version';

    private const TTL_HOURS = 6;

    public function version(): string
    {
        return (string) Cache::memo()->rememberForever(self::VERSION_KEY, fn (): string => Str::random(16));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function remember(string $name, Closure $callback): mixed
    {
        return Cache::remember("website:{$name}:".$this->version(), now()->addHours(self::TTL_HOURS), $callback);
    }

    /**
     * Start a new website version once the current transaction commits, so a
     * request in between cannot cache data that is about to change.
     */
    public function flush(): void
    {
        DB::afterCommit(fn () => Cache::memo()->forever(self::VERSION_KEY, Str::random(16)));
    }
}
