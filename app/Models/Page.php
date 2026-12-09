<?php

namespace App\Models;

/**
 * A website page served at /{slug}. Content is versioned; see
 * App\Services\Content for how drafts are saved and published.
 */
class Page extends VersionedModel
{
    public static function contentType(): string
    {
        return 'page';
    }

    public function syncPublishedRelations(?ContentVersion $version): void
    {
        //
    }
}
