<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A blog post served at /blog/{slug}. The categories and tags relations
 * reflect the published version only.
 *
 * @property bool $is_featured Mirrors the published version's "featured" flag.
 * @property bool $comments_enabled Whether visitors may comment. Not versioned: applies straight away.
 */
class Post extends VersionedModel
{
    public static function contentType(): string
    {
        return 'post';
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    protected function casts(): array
    {
        return [...parent::casts(), 'is_featured' => 'boolean', 'comments_enabled' => 'boolean'];
    }

    public function publishedColumns(?ContentVersion $version): array
    {
        return ['is_featured' => (bool) $version?->get('featured', false)];
    }

    public function syncPublishedRelations(?ContentVersion $version): void
    {
        $this->categories()->sync($version?->get('category_ids', []) ?? []);
        $this->tags()->sync($version?->get('tag_ids', []) ?? []);
    }
}
