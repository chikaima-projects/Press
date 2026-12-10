<?php

use App\Enums\MediaVisibility;
use App\Models\Media;
use App\Models\Page;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use App\Services\Content\PreviewTokenService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->editor = cmsUser('editor');
});

test('a published page is served at its slug with server-rendered metadata', function () {
    publishContent(Page::class, pageInput(['seo' => ['description' => 'All about us']]), $this->editor);

    $response = $this->get('/about-us');

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('website/page')
            ->where('page.title', 'About us')
            ->where('page.blocks.0.type', 'hero')
            ->where('page.blocks.1.data.html', '<p>Hello world</p>')
            ->missing('page.blocks.0.data.image_id')
            ->where('preview', false));

    $html = $response->getContent();
    expect($html)->toContain('<title inertia>About us – ')
        ->toContain('<meta name="description" content="All about us">')
        ->toContain('<link rel="canonical" href="'.url('/about-us').'">')
        ->toContain('<meta name="robots" content="index, follow')
        ->toContain('<meta property="og:title" content="About us">')
        ->toContain('"@type":"WebPage"')
        ->toContain('"@type":"BreadcrumbList"')
        ->not->toContain('BlogPosting');
});

test('drafts, unknown slugs and nested paths are not found and show the branded page', function () {
    app(ContentDraftService::class)->create($this->editor, Page::class, pageInput());

    $this->get('/about-us')->assertNotFound()->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 404));
    $this->get('/no-such-page')->assertNotFound();
    $this->get('/about-us/team')->assertNotFound();
    $this->get('/About-Us')->assertNotFound();
});

test('application routes win over page slugs', function () {
    $this->get('/login')->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/login'));
});

test('JSON clients and the admin panel keep the default error responses', function () {
    $this->getJson('/no-such-page')->assertNotFound()->assertJsonStructure(['message']);
    $this->get('/admin/no-such-thing')->assertNotFound()->assertDontSee('data-page', false);
});

test('blocks hidden through their visibility setting never reach the browser', function () {
    publishContent(Page::class, pageInput(['blocks' => [
        ['type' => 'hero', 'data' => ['heading' => 'Shown'], 'settings' => ['visibility' => 'mobile']],
        ['type' => 'hero', 'data' => ['heading' => 'Secret draft heading'], 'settings' => ['visibility' => 'hidden']],
    ]]), $this->editor);

    $this->get('/about-us')
        ->assertInertia(fn (Assert $page) => $page->has('page.blocks', 1)->where('page.blocks.0.settings.visibility', 'mobile'))
        ->assertDontSee('Secret draft heading');
});

test('rich text and metadata are escaped', function () {
    $evil = '<script>alert(1)</script>';
    publishContent(Page::class, pageInput([
        'title' => "Hi {$evil}",
        'seo' => ['description' => '</script><script>alert(2)</script>'],
        'blocks' => [['type' => 'rich_text', 'data' => ['content' => [
            'type' => 'doc',
            'content' => [['type' => 'paragraph', 'content' => [
                ['type' => 'text', 'text' => $evil],
                ['type' => 'text', 'text' => 'link', 'marks' => [['type' => 'link', 'attrs' => ['href' => 'https://example.com/?a="b"', 'target' => '_blank']]]],
            ]]],
        ]]]],
    ]), $this->editor);

    $response = $this->get('/about-us');

    $response->assertInertia(fn (Assert $page) => $page->where(
        'page.blocks.0.data.html',
        '<p>&lt;script&gt;alert(1)&lt;/script&gt;<a href="https://example.com/?a=&quot;b&quot;" target="_blank" rel="noopener noreferrer">link</a></p>',
    ));

    expect($response->getContent())->not->toContain('<script>alert')
        ->not->toContain('</script><script>');
});

test('only public media is exposed and missing images drop their block', function () {
    $public = Media::factory()->create(['alt_text' => 'Team photo']);
    $private = Media::factory()->create(['visibility' => MediaVisibility::Private, 'disk' => 'local']);

    publishContent(Page::class, pageInput(['blocks' => [
        ['type' => 'image', 'data' => ['media_id' => $public->id]],
        ['type' => 'image', 'data' => ['media_id' => $private->id]],
        ['type' => 'hero', 'data' => ['heading' => 'Hi', 'image_id' => $private->id]],
    ]]), $this->editor);

    $this->get('/about-us')->assertInertia(fn (Assert $page) => $page
        ->has('page.blocks', 2)
        ->where('page.blocks.0.data.image.alt', 'Team photo')
        ->where('page.blocks.0.data.image.url', $public->url())
        ->where('page.blocks.1.type', 'hero')
        ->where('page.blocks.1.data.image', null));
});

test('an administrator can choose the homepage, and its own URL redirects to it', function () {
    $page = publishContent(Page::class, pageInput(['title' => 'Welcome home', 'slug' => 'home-page']), $this->editor);

    $this->get('/')->assertInertia(fn (Assert $p) => $p->component('website/no-homepage'));

    setSetting('site.homepage_page_id', (string) $page->id);

    $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p->component('website/page')->where('page.title', 'Welcome home'))
        ->assertSee('<link rel="canonical" href="'.url('/').'">', false);
    $this->get('/home-page')->assertRedirect('/')->assertStatus(301);
});

test('a placeholder shows when the chosen page stops being eligible', function () {
    $page = publishContent(Page::class, pageInput(['slug' => 'home-page']), $this->editor);
    setSetting('site.homepage_page_id', (string) $page->id);

    app(ContentPublisher::class)->unpublish($this->editor, $page->fresh());
    $this->get('/')->assertInertia(fn (Assert $p) => $p->component('website/no-homepage'));

    $unlisted = publishContent(Page::class, pageInput(['slug' => 'other', 'visibility' => 'unlisted']), $this->editor);
    setSetting('site.homepage_page_id', (string) $unlisted->id);
    $this->get('/')->assertInertia(fn (Assert $p) => $p->component('website/no-homepage'));
});

test('content without blocks cannot be published', function () {
    $page = app(ContentDraftService::class)->create($this->editor, Page::class, pageInput(['blocks' => []]));

    expect(fn () => app(ContentPublisher::class)->publish($this->editor, $page->fresh()))
        ->toThrow(ValidationException::class);
});

test('unlisted pages are reachable but not indexed', function () {
    publishContent(Page::class, pageInput(['visibility' => 'unlisted']), $this->editor);

    $this->get('/about-us')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('application/ld+json', false);
});

test('private pages are only shown to users allowed to view them', function () {
    publishContent(Page::class, pageInput(['visibility' => 'private']), $this->editor);

    $this->get('/about-us')->assertForbidden()->assertDontSee('Hello world');
    $this->actingAs(cmsUser('author'))->get('/about-us')->assertForbidden();

    $this->actingAs($this->editor)->get('/about-us')->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('password-protected pages require the password and remember it for the session', function () {
    $page = publishContent(Page::class, pageInput(['visibility' => 'password', 'password' => 'open sesame']), $this->editor);

    $this->get('/about-us')->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('website/password')->missing('page'))
        ->assertDontSee('Hello world')
        ->assertDontSee('About us')
        ->assertHeader('Cache-Control', 'no-store, private');

    $this->from('/about-us')->post("/unlock/page/{$page->id}", ['password' => 'wrong password'])
        ->assertSessionHasErrors('password');

    $this->post("/unlock/page/{$page->id}", ['password' => 'open sesame'])->assertRedirect(url('/about-us'));

    $this->get('/about-us')->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('website/page'))
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('password access expires and ends when the password changes', function () {
    $page = publishContent(Page::class, pageInput(['visibility' => 'password', 'password' => 'open sesame']), $this->editor);
    $this->post("/unlock/page/{$page->id}", ['password' => 'open sesame']);

    $this->travel(config('cms.password_access_minutes') + 1)->minutes();
    $this->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/password'));
    $this->travelBack();

    $this->post("/unlock/page/{$page->id}", ['password' => 'open sesame']);
    app(ContentDraftService::class)->saveDraft($this->editor, $page->fresh(), pageInput(['visibility' => 'password', 'password' => 'new password!']), $page->fresh()->lock_version);
    app(ContentPublisher::class)->publish($this->editor, $page->fresh());

    $this->get('/about-us')->assertInertia(fn (Assert $p) => $p->component('website/password'));
});

test('password attempts are rate limited', function () {
    $page = publishContent(Page::class, pageInput(['visibility' => 'password', 'password' => 'open sesame']), $this->editor);
    RateLimiter::clear('content-password');

    foreach (range(1, 5) as $attempt) {
        $this->post("/unlock/page/{$page->id}", ['password' => "guess {$attempt}"])->assertSessionHasErrors('password');
    }

    $this->post("/unlock/page/{$page->id}", ['password' => 'open sesame'])->assertStatus(429);
});

test('public pages cannot be unlocked and unknown content is not found', function () {
    $page = publishContent(Page::class, pageInput(), $this->editor);

    $this->post("/unlock/page/{$page->id}", ['password' => 'anything'])->assertSessionHasErrors('password');
    $this->post('/unlock/page/999999', ['password' => 'anything'])->assertNotFound();
});

test('preview links render the draft through the public renderer without caching or indexing', function () {
    $page = publishContent(Page::class, pageInput(), $this->editor);
    app(ContentDraftService::class)->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Draft title']), $page->fresh()->lock_version);

    ['token' => $token] = app(PreviewTokenService::class)->create($this->editor, $page->fresh());

    $this->get("/preview/{$token}")->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('website/page')->where('page.title', 'Draft title')->where('preview', true))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeader('Referrer-Policy', 'no-referrer');

    $this->get('/about-us')->assertInertia(fn (Assert $p) => $p->where('page.title', 'About us'));
    $this->get('/preview/'.str_repeat('a', 48))->assertNotFound();
});

test('page slugs cannot use the new public route prefixes', function () {
    foreach (['preview', 'unlock', 'blog'] as $slug) {
        expect(fn () => app(ContentDraftService::class)->create($this->editor, Page::class, pageInput(['slug' => $slug])))
            ->toThrow(ValidationException::class);
    }
});
