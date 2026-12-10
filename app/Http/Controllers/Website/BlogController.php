<?php

namespace App\Http\Controllers\Website;

use App\Enums\ContentVisibility;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContentVersion;
use App\Models\Post;
use App\Models\Tag;
use App\Services\Comments\Comments;
use App\Services\Content\ContentValidator;
use App\Services\Website\ContentAccess;
use App\Services\Website\ContentPresenter;
use App\Services\Website\Seo;
use App\Services\Website\SiteInfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The public blog: index, category and tag archives, and single posts.
 * Listings only ever contain live, public posts.
 */
class BlogController extends Controller
{
    use RendersContent;

    private const RELATED_POSTS = 3;

    private const FEATURED_POSTS = 3;

    public function __construct(
        private readonly ContentPresenter $presenter,
        private readonly Seo $seo,
        private readonly SiteInfo $site,
    ) {}

    public function index(Request $request): Response
    {
        $posts = $this->paginate($this->listed(), $request);
        $featured = $posts->currentPage() === 1
            ? $this->listed()->where('is_featured', true)->limit(self::FEATURED_POSTS)->get()
            : collect();

        return $this->archive($request, $posts, [
            'title' => __('Blog'),
            'description' => null,
            'featured' => $this->presenter->postSummaries($featured),
        ], route('blog.index'));
    }

    public function category(Request $request, string $slug): Response
    {
        $category = Category::query()->where('slug', $slug)->firstOrFail();
        $posts = $this->paginate($this->listed()->whereHas('categories', fn (Builder $q) => $q->whereKey($category->getKey())), $request);

        return $this->archive($request, $posts, [
            'title' => $category->name,
            'description' => $category->getAttribute('description'),
            'kind' => 'category',
        ], route('blog.category', ['slug' => $category->slug]));
    }

    public function tag(Request $request, string $slug): Response
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();
        $posts = $this->paginate($this->listed()->whereHas('tags', fn (Builder $q) => $q->whereKey($tag->getKey())), $request);

        return $this->archive($request, $posts, [
            'title' => $tag->name,
            'description' => $tag->getAttribute('description'),
            'kind' => 'tag',
        ], route('blog.tag', ['slug' => $tag->slug]));
    }

    public function show(Request $request, string $slug): Response
    {
        abort_unless((bool) preg_match(ContentValidator::SLUG_PATTERN, $slug), 404);

        $post = Post::query()->live()
            ->with(['publishedVersion', 'author', 'categories', 'tags'])
            ->where('published_slug', $slug)
            ->first();

        abort_if(! $post || ! $post->publishedVersion, 404);

        return $this->render($request, $post, $post->publishedVersion);
    }

    public function render(Request $request, Post $post, ContentVersion $version, bool $preview = false): Response
    {
        if (! $preview && ($denied = $this->guard($request, $post, $version))) {
            return $denied;
        }

        $data = $this->presenter->post($post, $version);
        $related = $preview ? [] : $this->related($post);

        $seo = $this->postSeo($post, $version, $data, $preview);

        $response = Inertia::render('website/post', [
            'post' => $data,
            'related' => $related,
            'comments' => $preview ? null : $this->comments($request, $post),
            'preview' => $preview,
            'document_title' => $seo->title(),
        ])->withViewData(['seo' => $seo->toArray()]);

        return $preview ? $this->private($request, $response->toResponse($request)) : $this->respond($request, $response, $version, $post);
    }

    /**
     * The comment section, or null when comments are off for the site or this post.
     *
     * @return array<string, mixed>|null
     */
    private function comments(Request $request, Post $post): ?array
    {
        $comments = app(Comments::class);

        if (! $comments->openOn($post)) {
            return null;
        }

        $user = $request->user();

        return [
            'items' => $comments->thread($post, $user),
            'count' => $comments->approvedCount($post),
            'can_comment' => $comments->canComment($post, $user),
            'signed_in' => $user !== null,
            'needs_approval' => ! $comments->canModerate($user) && $comments->approval() !== 'none',
            'action' => route('blog.comments.store', ['slug' => $post->published_slug]),
            'token' => $user === null ? $comments->token() : null,
            'max_length' => Comments::MAX_LENGTH,
            'login_url' => Route::has('login') ? route('login') : null,
        ];
    }

    /**
     * @return Builder<Post>
     */
    private function listed(): Builder
    {
        return Post::query()
            ->listed()
            ->with(['publishedVersion', 'author', 'categories', 'tags'])
            ->orderByDesc('first_published_at')
            ->orderByDesc('id');
    }

    /**
     * @param  Builder<Post>  $query
     * @return LengthAwarePaginator<int, Post>
     */
    private function paginate(Builder $query, Request $request): LengthAwarePaginator
    {
        $posts = $query->paginate($this->site->postsPerPage())->withQueryString();

        abort_if($posts->currentPage() > 1 && $posts->isEmpty(), 404);

        return $posts;
    }

    /**
     * @param  LengthAwarePaginator<int, Post>  $posts
     * @param  array<string, mixed>  $archive
     */
    private function archive(Request $request, LengthAwarePaginator $posts, array $archive, string $canonical): Response
    {
        $page = $posts->currentPage();
        $canonical = $page > 1 ? $canonical.'?page='.$page : $canonical;

        $this->seo->page([
            'title' => $page > 1 ? __(':title – page :page', ['title' => $archive['title'], 'page' => $page]) : $archive['title'],
            'description' => $archive['description'] ?? null,
            'canonical' => $canonical,
        ]);
        $this->seo->addSchema([
            '@type' => 'CollectionPage',
            'name' => $archive['title'],
            'url' => $canonical,
            'isPartOf' => ['@id' => url('/').'#website'],
        ]);

        return Inertia::render('website/blog', [
            'archive' => $archive + ['kind' => 'index', 'featured' => []],
            'layout' => $this->site->blogLayout(),
            'document_title' => $this->seo->title(),
            'posts' => [
                'data' => $this->presenter->postSummaries($posts->getCollection()),
                'current_page' => $page,
                'last_page' => $posts->lastPage(),
                'total' => $posts->total(),
                'prev_url' => $posts->previousPageUrl(),
                'next_url' => $posts->nextPageUrl(),
            ],
        ])->withViewData(['seo' => $this->seo->toArray()])->toResponse($request);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function related(Post $post): array
    {
        $categoryIds = $post->categories->modelKeys();

        if ($categoryIds === []) {
            return [];
        }

        $related = $this->listed()
            ->whereKeyNot($post->getKey())
            ->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $categoryIds))
            ->limit(self::RELATED_POSTS)
            ->get();

        return $this->presenter->postSummaries($related);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function postSeo(Post $post, ContentVersion $version, array $data, bool $preview): Seo
    {
        $seo = (array) $version->get('seo', []);
        $canonical = $data['url'];
        $image = $this->presenter->imageUrl($seo['og_image_id'] ?? null) ?? $data['featured_image']['url'] ?? null;
        $description = $seo['description'] ?? $data['excerpt'] ?? null;
        $noindex = $preview || ($seo['noindex'] ?? false)
            || app(ContentAccess::class)->visibility($version) !== ContentVisibility::Public
            || app(ContentAccess::class)->needsSubscription($post, $version);

        $this->seo->page([
            'title' => $seo['title'] ?? $data['title'],
            'document_title' => filled($seo['title'] ?? null) ? $seo['title'] : null,
            'description' => $description,
            'og_title' => $seo['og_title'] ?? null,
            'og_description' => $seo['og_description'] ?? null,
            'canonical' => $seo['canonical_url'] ?? $canonical,
            'image' => $image,
            'type' => 'article',
            'noindex' => $noindex,
            'article' => array_filter([
                'published_time' => $data['published_at'],
                'modified_time' => $post->published_at?->toIso8601String(),
                'author' => $data['author']['name'] ?? null,
                'section' => $data['categories'][0]['name'] ?? null,
                'tags' => array_column($data['tags'], 'name'),
            ]),
        ]);

        $this->seo->addSchema(array_filter([
            '@type' => 'BlogPosting',
            'headline' => $data['title'],
            'description' => $description,
            'url' => $canonical,
            'mainEntityOfPage' => $canonical,
            'image' => $image,
            'datePublished' => $data['published_at'],
            'dateModified' => $post->published_at?->toIso8601String(),
            'author' => $data['author'] ? ['@type' => 'Person', 'name' => $data['author']['name']] : null,
            'publisher' => ['@id' => url('/').'#organization'],
        ]));

        $this->seo->breadcrumbs([
            ['name' => __('Home'), 'url' => url('/')],
            ['name' => __('Blog'), 'url' => route('blog.index')],
            ['name' => $data['title'], 'url' => $canonical],
        ]);

        return $this->seo;
    }
}
