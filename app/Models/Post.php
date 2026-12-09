<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A blog post served at /blog/{slug}. The categories and tags relations
 * reflect the published version only.
 *
 * @property bool $is_featured Mirrors the published version's "featured" flag.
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

    protected function casts(): array
    {
        return [...parent::casts(), 'is_featured' => 'boolean'];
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
