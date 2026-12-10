<?php

use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use App\Services\Content\ContentWorkflowService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->drafts = app(ContentDraftService::class);
    $this->publisher = app(ContentPublisher::class);
    $this->workflow = app(ContentWorkflowService::class);
});

test('the roles migration creates administrator, editor and author roles', function () {
    $permissions = fn (string $role) => Role::findByName($role)->permissions->pluck('name')->sort()->values()->all();

    expect($permissions('author'))->toBe(['create_media', 'create_post', 'update_post', 'view_any_media', 'view_any_post'])
        ->and($permissions('editor'))->toContain('publish_page', 'publish_post', 'update_any_post', 'manage_taxonomy')
        ->and($permissions('editor'))->not->toContain('view_audit_log')
        ->and($permissions('administrator'))->toContain('view_audit_log', 'publish_page');
});

test('authors can write posts and submit them for review', function () {
    $author = cmsUser('author');

    $post = $this->drafts->create($author, Post::class, postInput());
    $this->drafts->saveDraft($author, $post, postInput(['title' => 'Edited']), $post->lock_version);
    $this->workflow->submitForReview($author, $post->fresh());

    expect($post->fresh()->draftVersion->get('title'))->toBe('Edited');
});

test('authors cannot publish, schedule or approve', function (string $action) {
    $author = cmsUser('author');
    $post = $this->drafts->create($author, Post::class, postInput());
    $this->workflow->submitForReview($author, $post->fresh());

    match ($action) {
        'publish' => $this->publisher->publish($author, $post->fresh()),
        'schedule' => $this->publisher->schedule($author, $post->fresh(), now()->addDay()),
        'approve' => $this->workflow->approve($author, $post->fresh()),
        'delete' => $this->publisher->trash($author, $post->fresh()),
    };
})->with(['publish', 'schedule', 'approve', 'delete'])->throws(AuthorizationException::class);

test("authors cannot edit other authors' posts", function () {
    $other = $this->drafts->create(cmsUser('author'), Post::class, postInput());

    $this->drafts->saveDraft(cmsUser('author'), $other, postInput(['title' => 'Hijacked']), $other->lock_version);
})->throws(AuthorizationException::class);

test('authors cannot credit a post to someone else', function () {
    $author = cmsUser('author');

    try {
        $this->drafts->create($author, Post::class, postInput(['author_id' => cmsUser('author')->id]));
        $this->fail('Expected a validation error.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('author_id');
    }
});

test('authors cannot manage pages', function () {
    $this->drafts->create(cmsUser('author'), Page::class, pageInput());
})->throws(AuthorizationException::class);

test('editors can edit any post and publish it', function () {
    $post = $this->drafts->create(cmsUser('author'), Post::class, postInput());
    $editor = cmsUser('editor');

    $this->drafts->saveDraft($editor, $post, postInput(['title' => 'Tidied up']), $post->lock_version);
    $this->publisher->publish($editor, $post->fresh());

    expect($post->fresh()->isLive())->toBeTrue();
});

test('editors may credit a post to another user', function () {
    $author = cmsUser('author');

    $post = $this->drafts->create(cmsUser('editor'), Post::class, postInput(['author_id' => $author->id]));

    expect($post->draftVersion->get('author_id'))->toBe($author->id);
});

test('registered users have no content permissions', function (string $action) {
    $user = User::factory()->create();
    $page = $this->drafts->create(cmsUser('editor'), Page::class, pageInput());

    match ($action) {
        'create' => $this->drafts->create($user, Page::class, pageInput(['slug' => 'x'])),
        'update' => $this->drafts->saveDraft($user, $page, pageInput(), $page->lock_version),
        'publish' => $this->publisher->publish($user, $page),
    };
})->with(['create', 'update', 'publish'])->throws(AuthorizationException::class);

test('the super administrator can do everything', function () {
    $admin = cmsUser('admin');

    $page = $this->drafts->create($admin, Page::class, pageInput());
    $this->publisher->publish($admin, $page);

    expect($page->fresh()->isLive())->toBeTrue();
});

test('public registration never grants admin panel access', function () {
    Setting::updateOrCreate(
        ['key' => 'features.enable_registration'],
        ['value' => 'true', 'type' => 'boolean', 'group' => 'features']
    );

    $this->post('/register', [
        'name' => 'New Person',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'new@example.com')->firstOrFail();

    expect($user->getRoleNames()->all())->toBe(['user'])
        ->and($user->can('viewAny', Page::class))->toBeFalse()
        ->and($user->can('viewAny', Post::class))->toBeFalse();

    // Members never see the admin: they are sent to their own area.
    $this->get('/admin')->assertRedirect(route('dashboard'));
});
