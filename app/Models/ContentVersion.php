<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/**
 * Immutable snapshot of a page or post. Versions are created by the content
 * services and are never updated afterwards; only revision pruning deletes
 * them.
 *
 * @property int $id
 * @property string $versionable_type
 * @property int $versionable_id
 * @property int $version_number
 * @property int $schema_version
 * @property array<string, mixed> $content
 * @property string|null $change_description
 * @property int|null $restored_from_id
 * @property int|null $created_by
 * @property-read VersionedModel|ReusableSection|null $versionable
 */
class ContentVersion extends Model
{
    public const UPDATED_AT = null;

    /**
     * Version of the snapshot format (top-level fields). Block-level schema
     * versions are tracked per block instance.
     */
    public const SCHEMA_VERSION = 1;

    protected $guarded = ['id'];

    protected $casts = [
        'content' => 'array',
        'version_number' => 'integer',
        'schema_version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Content versions are immutable.');
        });
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function versionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function restoredFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'restored_from_id');
    }

    public function mediaReferences(): HasMany
    {
        return $this->hasMany(MediaReference::class);
    }

    public function previewTokens(): HasMany
    {
        return $this->hasMany(PreviewToken::class);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->content, $key, $default);
    }
}
