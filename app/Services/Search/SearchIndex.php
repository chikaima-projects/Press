<?php

namespace App\Services\Search;

use App\Blocks\BlockRegistry;
use App\Models\Page;
use App\Models\Post;
use App\Models\SearchDocument;
use App\Models\VersionedModel;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/**
 * Keeps search_documents in step with what is live: only live, public
 * content without a plan lock is indexed, so a search can never reveal a
 * draft, a scheduled version, or restricted or archived content.
 */
class SearchIndex
{
    /** Searchable body text kept per item. */
    private const BODY_LIMIT = 60000;

    public function __construct(private readonly BlockRegistry $blocks) {}

    /**
     * Index the content as it is live now, or drop it when it is not listed.
     */
    public function sync(VersionedModel $content): void
    {
        $listed = $content::query()->listed()->with('publishedVersion')->whereKey($content->getKey())->first();
        $version = $listed?->publishedVersion;

        if ($listed === null || $version === null || blank($listed->published_slug)) {
            $this->remove($content::contentType(), (int) $content->getKey());

            return;
        }

        $terms = $listed instanceof Post
            ? $listed->categories()->pluck('name')->merge($listed->tags()->pluck('name'))->implode(' ')
            : null;

        SearchDocument::query()->updateOrCreate(
            ['content_type' => $content::contentType(), 'content_id' => $content->getKey()],
            [
                'slug' => $listed->published_slug,
                'title' => Str::limit((string) $version->get('title'), 497),
                'excerpt' => $version->get('excerpt') ?: null,
                'terms' => $terms ?: null,
                'body' => Str::limit(trim((string) preg_replace('/\s+/u', ' ', $this->blocks->plainText((array) $version->get('blocks', [])))), self::BODY_LIMIT, ''),
                'published_at' => $listed->first_published_at ?? $listed->published_at,
            ],
        );
    }

    /**
     * Index by morph type ("page", "post") and ID, as content events carry them.
     */
    public function syncById(string $type, int $id): void
    {
        $class = Relation::getMorphedModel($type);

        if ($class === null || ! is_subclass_of($class, VersionedModel::class)) {
            return;
        }

        $content = $class::query()->withTrashed()->find($id);

        $content === null ? $this->remove($type, $id) : $this->sync($content);
    }

    public function remove(string $type, int $id): void
    {
        SearchDocument::query()->where('content_type', $type)->where('content_id', $id)->delete();
    }

    /**
     * Rebuild the whole index. Returns the number of items indexed.
     */
    public function rebuild(): int
    {
        SearchDocument::query()->delete();

        foreach ([Page::class, Post::class] as $class) {
            $class::query()->listed()->lazyById(200)->each(fn (VersionedModel $content) => $this->sync($content));
        }

        return SearchDocument::query()->count();
    }
}
