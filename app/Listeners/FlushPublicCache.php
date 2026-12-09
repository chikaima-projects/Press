<?php

namespace App\Listeners;

use App\Events\Content\ContentPublished;
use App\Events\Content\ContentUnpublished;
use App\Services\Website\PublicCache;

/**
 * Publishing or taking content offline changes the sitemap and feed.
 * Settings, taxonomy, redirect and design changes flush it too (see
 * AppServiceProvider and SiteDesignService).
 */
class FlushPublicCache
{
    public function __construct(private readonly PublicCache $cache) {}

    public function handleContentPublished(ContentPublished $event): void
    {
        $this->cache->flush();
    }

    public function handleContentUnpublished(ContentUnpublished $event): void
    {
        $this->cache->flush();
    }
}
