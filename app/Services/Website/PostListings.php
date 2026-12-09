<?php

namespace App\Services\Website;

use App\Models\Category;
use App\Models\Post;
use App\Support\Features;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Posts for the Blog posts block. Only live, public posts that are not
 * locked to a plan are listed (Post::listed), and nothing at all while the
 * blog is turned off.
 */
class PostListings
{
    /**
     * @param  array<string, mixed>  $data  The block's validated data.
     * @param  int|null  $currentPostId  The post being read, for related posts.
     * @return array<string, mixed>|null
     */
    public function forBlock(array $data, ?int $currentPostId = null): ?array
    {
        if (! Features::module('blog')) {
            return null;
        }

        $count = (int) $data['count'];
        $more = ['label' => __('View all posts'), 'url' => route('blog.index', [], false)];

        $posts = match ($data['source']) {
            'featured' => $this->query()->where('is_featured', true)->limit($count)->get(),
            'selected' => $this->selected(array_map('intval', (array) ($data['post_ids'] ?? []))),
            'category' => ($category = Category::query()->find((int) $data['category_id']))
                ? $this->query()->whereHas('categories', fn (Builder $q) => $q->whereKey($category->getKey()))->limit($count)->get()
                : new Collection,
            'related' => $this->related($currentPostId, $count),
            default => $this->query()->limit($count)->get(),
        };

        if ($posts->isEmpty()) {
            return null;
        }

        if ($data['source'] === 'category' && isset($category)) {
            $more = ['label' => __('More in :category', ['category' => $category->name]), 'url' => route('blog.category', ['slug' => $category->slug], false)];
        }

        return [
            'variant' => $data['variant'],
            'heading' => $data['heading'],
            'intro' => $data['intro'],
            'posts' => app(ContentPresenter::class)->postSummaries($posts),
            'more' => $data['show_more_link'] && $data['source'] !== 'related' ? $more : null,
        ];
    }

    /**
     * @return Builder<Post>
     */
    private function query(): Builder
    {
        return Post::query()
            ->listed()
            ->with(['publishedVersion', 'author', 'categories', 'tags'])
            ->orderByDesc('first_published_at')
            ->orderByDesc('id');
    }

    /**
     * Hand-picked posts in the order they were chosen.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Post>
     */
    private function selected(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $order = array_flip($ids);

        return $this->query()->whereKey($ids)->get()->sortBy(fn (Post $post) => $order[$post->getKey()])->values();
    }

    /**
     * Posts sharing a category with the post being read, else a tag.
     *
     * @return Collection<int, Post>
     */
    private function related(?int $postId, int $count): Collection
    {
        $post = $postId ? Post::query()->with(['categories:id', 'tags:id'])->find($postId) : null;

        if ($post === null) {
            return new Collection;
        }

        foreach (['categories' => $post->categories->modelKeys(), 'tags' => $post->tags->modelKeys()] as $relation => $ids) {
            if ($ids === []) {
                continue;
            }

            $posts = $this->query()
                ->whereKeyNot($post->getKey())
                ->whereHas($relation, fn (Builder $q) => $q->whereIn("{$relation}.id", $ids))
                ->limit($count)
                ->get();

            if ($posts->isNotEmpty()) {
                return $posts;
            }
        }

        return new Collection;
    }
}
