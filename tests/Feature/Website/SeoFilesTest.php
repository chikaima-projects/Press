<?php

use App\Filament\Content\ContentEditor;
use App\Models\Category;
use App\Models\Page;
use App\Models\PageView;
use App\Models\Post;
use App\Models\SubscriptionPlan;
use App\Models\Tag;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use App\Services\Website\Feed;
use App\Services\Website\Homepage;
use App\Support\Features;

beforeEach(function () {
    $this->editor = cmsUser('editor');
});

/**
 * @return list<string>
 */
function sitemapUrls(): array
{
    $response = test()->get('/sitemap.xml')->assertOk();
    $xml = simplexml_load_string($response->getContent());

    return array_map(fn ($url) => (string) $url->loc, iterator_to_array($xml->url, false));
}

test('the sitemap lists only canonical, live, public and indexable addresses', function () {
    publishContent(Page::class, pageInput(['slug' => 'about-us']), $this->editor);
    publishContent(Page::class, pageInput(['slug' => 'hidden', 'seo' => ['noindex' => true]]), $this->editor);
    publishContent(Page::class, pageInput(['slug' => 'copy', 'seo' => ['canonical_url' => 'https://example.org/original']]), $this->editor);
    publishContent(Page::class, pageInput(['slug' => 'self', 'seo' => ['canonical_url' => url('/self')]]), $this->editor);
    publishContent(Page::class, pageInput(['slug' => 'unlisted', 'visibility' => 'unlisted']), $this->editor);
    publishContent(Page::class, pageInput(['slug' => 'secret', 'visibility' => 'password', 'password' => 'secret pass']), $this->editor);
    publishContent(Page::class, pageInput(['slug' => 'staff', 'visibility' => 'private']), $this->editor);
    publishContent(Page::class, pageInput(['slug' => 'members', 'visibility' => 'members']), $this->editor);
    publishContent(Page::class, pageInput(['slug' => 'locked']), $this->editor)
        ->plans()->attach(SubscriptionPlan::factory()->create());
    app(ContentDraftService::class)->create($this->editor, Page::class, pageInput(['slug' => 'draft']));

    $news = Category::create(['name' => 'News', 'slug' => 'news']);
    Category::create(['name' => 'Empty', 'slug' => 'empty']);
    $tag = Tag::create(['name' => 'Laravel', 'slug' => 'laravel']);
    publishContent(Post::class, postInput(['slug' => 'hello', 'category_ids' => [$news->id], 'tag_ids' => [$tag->id]]), $this->editor);
    publishContent(Post::class, postInput(['slug' => 'private-post', 'visibility' => 'unlisted']), $this->editor);

    expect(sitemapUrls())->toEqualCanonicalizing([
        url('/'),
        url('/about-us'),
        url('/self'),
        route('blog.index'),
        route('blog.category', ['slug' => 'news']),
        route('blog.tag', ['slug' => 'laravel']),
        route('blog.show', ['slug' => 'hello']),
    ]);
});

test('the homepage page is listed once, at the root', function () {
    $home = publishContent(Page::class, pageInput(['slug' => 'welcome']), $this->editor);
    setSetting(Homepage::SETTING, (string) $home->id);

    expect(sitemapUrls())->toContain(url('/'))->not->toContain(url('/welcome'));
});

test('the sitemap leaves the blog out when it is turned off', function () {
    publishContent(Post::class, postInput(['slug' => 'hello']), $this->editor);
    setSetting(Features::BLOG, 'false');

    expect(sitemapUrls())->toBe([url('/')]);
});

test('the sitemap is cached and rebuilt when content is published or unpublished', function () {
    expect(sitemapUrls())->not->toContain(url('/about-us'));

    $page = publishContent(Page::class, pageInput(['slug' => 'about-us']), $this->editor);
    expect(sitemapUrls())->toContain(url('/about-us'));

    // Cached: a change made behind the services' back does not show.
    Page::query()->whereKey($page->id)->update(['published_slug' => 'renamed']);
    expect(sitemapUrls())->toContain(url('/about-us'));

    app(ContentPublisher::class)->unpublish($this->editor, $page->fresh());
    expect(sitemapUrls())->not->toContain(url('/about-us'))->not->toContain(url('/renamed'));
});

test('renaming a category rebuilds the sitemap', function () {
    $news = Category::create(['name' => 'News', 'slug' => 'news']);
    publishContent(Post::class, postInput(['slug' => 'hello', 'category_ids' => [$news->id]]), $this->editor);
    expect(sitemapUrls())->toContain(route('blog.category', ['slug' => 'news']));

    $news->update(['slug' => 'updates']);

    expect(sitemapUrls())->toContain(route('blog.category', ['slug' => 'updates']));
});

test('the feed is valid RSS with the newest public posts', function () {
    $news = Category::create(['name' => 'News & Notes', 'slug' => 'news']);
    publishContent(Post::class, postInput(['title' => 'Older', 'slug' => 'older']), $this->editor);
    $this->travel(1)->minutes();
    publishContent(Post::class, postInput(['title' => 'Fish & <Chips>', 'slug' => 'newer', 'excerpt' => 'Tasty.', 'category_ids' => [$news->id]]), $this->editor);
    publishContent(Post::class, postInput(['title' => 'Hidden', 'slug' => 'hidden', 'visibility' => 'unlisted']), $this->editor);
    publishContent(Post::class, postInput(['title' => 'Locked', 'slug' => 'locked', 'visibility' => 'password', 'password' => 'secret pass']), $this->editor);
    publishContent(Post::class, postInput(['title' => 'Members', 'slug' => 'members', 'visibility' => 'members']), $this->editor);

    $response = $this->get('/feed.xml')->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('application/rss+xml');

    $xml = simplexml_load_string($response->getContent());
    $items = $xml->channel->item;

    expect((string) $xml['version'])->toBe('2.0')
        ->and(count($items))->toBe(2)
        ->and((string) $items[0]->title)->toBe('Fish & <Chips>')
        ->and((string) $items[0]->link)->toBe(route('blog.show', ['slug' => 'newer']))
        ->and((string) $items[0]->guid)->toBe(route('blog.show', ['slug' => 'newer']))
        ->and((string) $items[0]->description)->toBe('Tasty.')
        ->and((string) $items[0]->category)->toBe('News & Notes')
        ->and((string) $items[0]->children('dc', true)->creator)->toBe($this->editor->name)
        ->and((string) $items[0]->pubDate)->not->toBe('')
        ->and((string) $items[1]->title)->toBe('Older')
        ->and($response->getContent())->not->toContain('Post body');
});

test('the feed holds the twenty newest posts', function () {
    foreach (range(1, Feed::LIMIT + 2) as $i) {
        publishContent(Post::class, postInput(['title' => "Post {$i}", 'slug' => "post-{$i}"]), $this->editor);
        $this->travel(1)->minutes();
    }

    $items = simplexml_load_string($this->get('/feed.xml')->getContent())->channel->item;

    expect(count($items))->toBe(Feed::LIMIT)
        ->and((string) $items[0]->title)->toBe('Post '.(Feed::LIMIT + 2));
});

test('there is no feed when the blog is turned off', function () {
    setSetting(Features::BLOG, 'false');

    $this->get('/feed.xml')->assertNotFound();
});

test('public pages link to the feed while the blog is on', function () {
    $this->get('/')->assertSee('type="application/rss+xml"', false);

    setSetting(Features::BLOG, 'false');

    $this->get('/')->assertDontSee('application/rss+xml', false);
});

test('robots.txt points to the sitemap', function () {
    $response = $this->get('/robots.txt')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/plain')
        ->and($response->getContent())->toContain('User-agent: *')
        ->toContain('Disallow: /admin')
        ->toContain('Sitemap: '.url('/sitemap.xml'));
});

test('reading these files is not counted as a page view', function () {
    setSetting(Features::ANALYTICS, 'true');

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh) Safari/605.1')->get('/sitemap.xml')->assertOk();
    $this->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh) Safari/605.1')->get('/feed.xml')->assertOk();

    expect(PageView::query()->count())->toBe(0);
});

test('locking live content to a plan takes it out of the sitemap straight away', function () {
    $page = publishContent(Page::class, pageInput(['slug' => 'about-us']), $this->editor);
    expect(sitemapUrls())->toContain(url('/about-us'));

    (new ContentEditor)->syncPlans($page, ['plan_ids' => [SubscriptionPlan::factory()->create()->id]]);

    expect(sitemapUrls())->not->toContain(url('/about-us'));
});
