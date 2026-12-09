<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A blog post served at /blog/{slug}. The categories and tags relations
 * reflect the published version only.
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

    public function syncPublishedRelations(?ContentVersion $version): void
    {
        $this->categories()->sync($version?->get('category_ids', []) ?? []);
        $this->tags()->sync($version?->get('tag_ids', []) ?? []);
    }
}
