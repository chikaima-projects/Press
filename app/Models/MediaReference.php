<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Records that a retained content version uses a media item, and where.
 *
 * @property int $media_id
 * @property int $content_version_id
 * @property string $field
 * @property-read Media $media
 * @property-read ContentVersion|null $contentVersion
 */
class MediaReference extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function contentVersion(): BelongsTo
    {
        return $this->belongsTo(ContentVersion::class);
    }
}
