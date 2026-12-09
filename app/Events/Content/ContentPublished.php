<?php

namespace App\Events\Content;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched after the publishing transaction commits. Listeners invalidate
 * caches and refresh sitemap, RSS and search data.
 */
class ContentPublished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $contentType,
        public readonly int $contentId,
        public readonly int $versionId,
        public readonly ?string $previousSlug,
        public readonly string $slug,
    ) {}
}
