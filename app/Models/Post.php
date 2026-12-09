<?php

namespace App\Models;

use App\Models\Concerns\HasContentVersions;
use App\Models\Contracts\VersionedContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A blog post served at /blog/{slug}. The categories and tags relations
 * reflect the published version only.
 */
class Post extends Model implements VersionedContent
{
    use HasContentVersions, SoftDeletes;

    protected $guarded = ['*'];

    public static function contentType(): string
    {
        return 'post';
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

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
