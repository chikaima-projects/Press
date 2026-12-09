<?php

namespace App\Models\Contracts;

use App\Enums\ContentState;
use App\Models\ContentVersion;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A content item (page or post) whose editable content lives in immutable
 * ContentVersion rows.
 *
 * @property int $id
 * @property int|null $author_id
 * @property int|null $draft_version_id
 * @property int|null $published_version_id
 * @property int|null $scheduled_version_id
 * @property int $lock_version
 */
interface VersionedContent
{
    /**
     * Short, stable type name stored in content_versions ("page", "post").
     */
    public static function contentType(): string;

    public function versions(): MorphMany;

    public function draftVersion(): BelongsTo;

    public function publishedVersion(): BelongsTo;

    public function scheduledVersion(): BelongsTo;

    public function state(): ContentState;

    public function isLive(): bool;

    public function hasUnpublishedChanges(): bool;

    /**
     * Called inside the publication transaction to update data derived from
     * the newly published version (e.g. taxonomy pivots).
     */
    public function syncPublishedRelations(?ContentVersion $version): void;
}
