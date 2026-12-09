<?php

namespace App\Events\Content;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Dispatched after content stops being public (unpublished, archived or
 * deleted) and the transaction commits.
 */
class ContentUnpublished implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly string $contentType,
        public readonly int $contentId,
        public readonly ?string $slug,
    ) {}
}
