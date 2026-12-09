<?php

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use App\Support\Features;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->editor = cmsUser('editor');
});

function blogPost(string $slug, array $overrides = [], ?User $editor = null): Post
{
    return publishContent(Post::class, postInput(['title' => ucfirst(str_replace('-', ' ', $slug)), 'slug' => $slug] + $overrides), $editor);
}

test('the blog lists only live public posts, newest first', function () {
    blogPost('older', editor: $this->editor);
    $this->travel(1)->minutes();
    blogPost('newer', editor: $this->editor);
    blogPost('hidden', ['visibility' => 'unlisted'], $this->editor);
    blogPost('locked', ['visibility' => 'password', 'password' => 'secret pass'], $this->editor);
    app(ContentDraftService::class)->create($this->editor, Post::class, postInput(['slug' => 'draft']));

    $this->get('/blog')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('website/blog')
        ->where('archive.kind', 'index')
        ->has('posts.data', 2)
        ->where('posts.data.0.slug', 'newer')
        ->where('posts.data.1.slug', 'older')
        ->missing('posts.data.0.blocks')
        ->where('posts.data.0.author.name', $this->editor->name)
        ->missing('posts.data.0.author.email'));
});

test('featured posts are shown first on the blog index', function () {
    blogPost('regular', editor: $this->editor);
    blogPost('star', ['featured' => true], $this->editor);

    expect(Post::where('published_slug', 'star')->value('is_featured'))->toBeTruthy();

    $this->get('/blog')->assertInertia(fn (Assert $page) => $page
        ->has('archive.featured', 1)
        ->where('archive.featured.0.slug', 'star'));
});

test('the featured flag is cleared when a post is unpublished', function () {
    $post = blogPost('star', ['featured' => true], $this->editor);

    app(ContentPublisher::class)->unpublish($this->editor, $post);

    expect($post->fresh()->is_featured)->toBeFalse();
});

test('category and tag archives list matching posts', function () {
    $news = Category::create(['name' => 'News', 'slug' => 'news']);
    $tag = Tag::create(['name' => 'Laravel', 'slug' => 'laravel']);
    blogPost('in-news', ['category_ids' => [$news->id], 'tag_ids' => [$tag->id]], $this->editor);
    blogPost('elsewhere', editor: $this->editor);

    $this->get('/blog/category/news')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('archive.kind', 'category')
        ->where('archive.title', 'News')
        ->has('posts.data', 1)
        ->where('posts.data.0.categories.0.url', route('blog.category', ['slug' => 'news'])));

    $this->get('/blog/tag/laravel')->assertOk()->assertInertia(fn (Assert $page) => $page->has('posts.data', 1));
    $this->get('/blog/category/missing')->assertNotFound();
});

test('a post page has article metadata, a table of contents and related posts', function () {
    $news = Category::create(['name' => 'News', 'slug' => 'news']);
    blogPost('related-one', ['category_ids' => [$news->id]], $this->editor);
    blogPost('with-toc', [
        'category_ids' => [$news->id],
        'toc_enabled' => true,
        'blocks' => [['type' => 'rich_text', 'data' => ['content' => [
            'type' => 'doc',
            'content' => [
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Getting started']]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Body']]],
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Getting started']]],
            ],
        ]]]],
    ], $this->editor);

    $response = $this->get('/blog/with-toc');

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('website/post')
        ->where('post.toc.0.id', 'getting-started')
        ->where('post.toc.1.id', 'getting-started-2')
        ->has('related', 1)
        ->where('related.0.slug', 'related-one'));

    expect($response->getContent())
        ->toContain('<meta property="og:type" content="article">')
        ->toContain('<meta property="article:section" content="News">')
        ->toContain('"@type":"BlogPosting"')
        ->toContain('<meta name="description" content="A short summary.">');
});

test('blog pages beyond the last one are not found', function () {
    blogPost('only', editor: $this->editor);

    $this->get('/blog?page=5')->assertNotFound();
});

test('the blog can be switched off', function () {
    blogPost('only', editor: $this->editor);
    setSetting(Features::BLOG, 'false');

    $this->get('/blog')->assertNotFound();
    $this->get('/blog/only')->assertNotFound();
});

test('blog layout and page size come from site settings', function () {
    foreach (['a-post', 'b-post', 'c-post'] as $slug) {
        blogPost($slug, editor: $this->editor);
    }
    setSetting('blog.layout', 'list');
    setSetting('blog.posts_per_page', '2');

    $this->get('/blog')->assertInertia(fn (Assert $page) => $page
        ->where('layout', 'list')
        ->has('posts.data', 2)
        ->where('posts.last_page', 2));
});
