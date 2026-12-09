<?php

namespace App\Listeners;

use App\Events\Content\ContentPublished;
use App\Events\Content\ContentUnpublished;
use App\Services\Search\SearchIndex;

/**
 * Publishing puts content into site search (when it is public); taking it
 * offline removes it.
 */
class UpdateSearchIndex
{
    public function __construct(private readonly SearchIndex $index) {}

    public function handleContentPublished(ContentPublished $event): void
    {
        $this->index->syncById($event->contentType, $event->contentId);
    }

    public function handleContentUnpublished(ContentUnpublished $event): void
    {
        $this->index->remove($event->contentType, $event->contentId);
    }
}
