<?php

namespace App\Models\Concerns;

use App\Enums\ContentState;
use App\Enums\ContentVisibility;
use App\Enums\DraftStatus;
use App\Models\ContentVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Shared behaviour for pages and posts. Pointer columns and the draft status
 * are only changed by the content services, never mass-assigned.
 */
trait HasContentVersions
{
    public function initializeHasContentVersions(): void
    {
        $this->mergeCasts([
            'draft_status' => DraftStatus::class,
            'published_visibility' => ContentVisibility::class,
            'published_at' => 'datetime',
            'first_published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'archived_at' => 'datetime',
            'lock_version' => 'integer',
        ]);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function versions(): MorphMany
    {
        return $this->morphMany(ContentVersion::class, 'versionable');
    }

    public function draftVersion(): BelongsTo
    {
        return $this->belongsTo(ContentVersion::class, 'draft_version_id');
    }

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(ContentVersion::class, 'published_version_id');
    }

    public function scheduledVersion(): BelongsTo
    {
        return $this->belongsTo(ContentVersion::class, 'scheduled_version_id');
    }

    public function isLive(): bool
    {
        return $this->published_version_id !== null && $this->archived_at === null;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft_version_id !== $this->published_version_id;
    }

    public function state(): ContentState
    {
        return match (true) {
            $this->archived_at !== null => ContentState::Archived,
            $this->scheduled_version_id !== null => ContentState::Scheduled,
            $this->isLive() && ! $this->hasUnpublishedChanges() => ContentState::Published,
            default => ContentState::from(($this->draft_status ?? DraftStatus::Draft)->value),
        };
    }

    /**
     * Content that is live, whatever its visibility.
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->whereNotNull('published_version_id')->whereNull('archived_at');
    }

    /**
     * Live content that may appear in public listings, search, sitemap and RSS.
     */
    public function scopeListed(Builder $query): Builder
    {
        return $query->live()->where('published_visibility', ContentVisibility::Public->value);
    }
}
