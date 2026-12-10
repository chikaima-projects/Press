<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The single row that points at the draft and the live website design.
 *
 * @property int $id
 * @property int|null $draft_version_id
 * @property int|null $published_version_id
 * @property int|null $published_by
 * @property Carbon|null $published_at
 * @property int $lock_version
 * @property-read DesignVersion|null $draftVersion
 * @property-read DesignVersion|null $publishedVersion
 */
class SiteDesign extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'published_at' => 'datetime',
        'lock_version' => 'integer',
    ];

    /**
     * @return BelongsTo<DesignVersion, $this>
     */
    public function draftVersion(): BelongsTo
    {
        return $this->belongsTo(DesignVersion::class, 'draft_version_id');
    }

    /**
     * @return BelongsTo<DesignVersion, $this>
     */
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(DesignVersion::class, 'published_version_id');
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft_version_id !== null && $this->draft_version_id !== $this->published_version_id;
    }
}
