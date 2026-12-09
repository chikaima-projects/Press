<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Blocks made once and shown wherever the Reusable section block points to
 * them. Changed through App\Services\Content\ReusableSections only.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property int|null $draft_version_id
 * @property int|null $published_version_id
 * @property Carbon|null $published_at
 * @property int|null $published_by
 * @property int $lock_version
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ContentVersion|null $draftVersion
 * @property-read ContentVersion|null $publishedVersion
 */
class ReusableSection extends Model
{
    public const MORPH = 'reusable_section';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'lock_version' => 'integer'];
    }

    /**
     * @return MorphMany<ContentVersion, $this>
     */
    public function versions(): MorphMany
    {
        return $this->morphMany(ContentVersion::class, 'versionable');
    }

    /**
     * @return BelongsTo<ContentVersion, $this>
     */
    public function draftVersion(): BelongsTo
    {
        return $this->belongsTo(ContentVersion::class, 'draft_version_id');
    }

    /**
     * @return BelongsTo<ContentVersion, $this>
     */
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(ContentVersion::class, 'published_version_id');
    }

    public function isLive(): bool
    {
        return $this->published_version_id !== null;
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft_version_id !== null && $this->draft_version_id !== $this->published_version_id;
    }
}
