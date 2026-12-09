<?php

use App\Enums\ContentState;
use App\Enums\DraftStatus;
use App\Events\Content\ContentPublished;
use App\Events\Content\ContentUnpublished;
use App\Models\AuditEvent;
use App\Models\Category;
use App\Models\ContentVersion;
use App\Models\Page;
use App\Models\Post;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use App\Services\Content\ContentWorkflowService;
use App\Services\Content\Exceptions\ContentConflictException;
use App\Services\Content\Exceptions\InvalidWorkflowTransition;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->editor = cmsUser('editor');
    $this->drafts = app(ContentDraftService::class);
    $this->publisher = app(ContentPublisher::class);
    $this->workflow = app(ContentWorkflowService::class);
});

test('creating a page stores the content in a first draft version', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());

    expect($page->draftVersion->version_number)->toBe(1)
        ->and($page->draftVersion->get('title'))->toBe('About us')
        ->and($page->draftVersion->get('template'))->toBe('default')
        ->and($page->published_version_id)->toBeNull()
        ->and($page->author_id)->toBe($this->editor->id)
        ->and($page->state())->toBe(ContentState::Draft);

    $blocks = $page->draftVersion->get('blocks');
    expect($blocks)->toHaveCount(2)
        ->and($blocks[0]['id'])->toBeString()->not->toBeEmpty()
        ->and($blocks[0]['version'])->toBe(1);
});

test('creating a post records reading time and the author', function () {
    $post = $this->drafts->create($this->editor, Post::class, postInput());

    expect($post->draftVersion->get('author_id'))->toBe($this->editor->id)
        ->and($post->draftVersion->get('reading_time_minutes'))->toBe(1);
});

test('publishing makes the draft version live', function () {
    Event::fake([ContentPublished::class]);
    $page = $this->drafts->create($this->editor, Page::class, pageInput());

    $version = $this->publisher->publish($this->editor, $page);

    $page->refresh();
    expect($page->published_version_id)->toBe($version->id)
        ->and($page->published_slug)->toBe('about-us')
        ->and($page->published_visibility->value)->toBe('public')
        ->and($page->first_published_at)->not->toBeNull()
        ->and($page->state())->toBe(ContentState::Published);

    Event::assertDispatched(ContentPublished::class, fn ($e) => $e->contentId === $page->id && $e->slug === 'about-us');
    expect(AuditEvent::where('action', 'content.published')->where('content_version_id', $version->id)->exists())->toBeTrue();
});

test('editing a published page never changes the live version', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $live = $this->publisher->publish($this->editor, $page);

    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Draft title']), $page->fresh()->lock_version);

    $page->refresh();
    expect($page->publishedVersion->get('title'))->toBe('About us')
        ->and($page->published_version_id)->toBe($live->id)
        ->and($page->draftVersion->get('title'))->toBe('Draft title')
        ->and($page->hasUnpublishedChanges())->toBeTrue()
        ->and($page->isLive())->toBeTrue();
});

test('publishing the replacement swaps the live version', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->publish($this->editor, $page);
    $draft = $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Version two']), $page->fresh()->lock_version);

    $this->publisher->publish($this->editor, $page->fresh());

    expect($page->fresh()->publishedVersion->id)->toBe($draft->id)
        ->and($page->fresh()->publishedVersion->get('title'))->toBe('Version two');
});

test('versions are immutable', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());

    $page->draftVersion->content = ['title' => 'tampered'];
    $page->draftVersion->save();
})->throws(LogicException::class);

test('a failed publication leaves the previous live version intact', function () {
    // Page C holds the URL "contact" in its draft, then is deleted, freeing it.
    $c = $this->drafts->create($this->editor, Page::class, pageInput(['slug' => 'contact']));
    $this->publisher->trash($this->editor, $c);

    // Page B is live, and its new draft moves it to the now-free "contact" URL.
    $b = $this->drafts->create($this->editor, Page::class, pageInput(['slug' => 'b']));
    $live = $this->publisher->publish($this->editor, $b);
    $this->drafts->saveDraft($this->editor, $b->fresh(), pageInput(['slug' => 'contact']), $b->fresh()->lock_version);

    // C is restored and published first, taking "contact".
    $this->publisher->restoreTrashed($this->editor, Page::withTrashed()->find($c->id));
    $this->publisher->publish($this->editor, $c->fresh());

    expect(fn () => $this->publisher->publish($this->editor, $b->fresh()))->toThrow(ValidationException::class);

    $b->refresh();
    expect($b->published_version_id)->toBe($live->id)
        ->and($b->published_slug)->toBe('b')
        ->and($b->isLive())->toBeTrue();
});

test('slugs must be unique among pages', function () {
    $this->drafts->create($this->editor, Page::class, pageInput());

    $this->drafts->create($this->editor, Page::class, pageInput(['title' => 'Copy']));
})->throws(ValidationException::class);

test('pages and posts have separate slug namespaces', function () {
    $this->drafts->create($this->editor, Page::class, pageInput(['slug' => 'news']));
    $post = $this->drafts->create($this->editor, Post::class, postInput(['slug' => 'news']));

    expect($post->draft_slug)->toBe('news');
});

test('reserved application routes cannot be used as page slugs', function (string $slug) {
    try {
        $this->drafts->create($this->editor, Page::class, pageInput(['slug' => $slug]));
        $this->fail("Slug [{$slug}] should be reserved.");
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey('slug');
    }
})->with(['admin', 'dashboard', 'login', 'register', 'settings', 'billing', 'blog', 'search', 'storage']);

test('invalid slugs are rejected', function (string $slug) {
    $this->drafts->create($this->editor, Page::class, pageInput(['slug' => $slug]));
})->with(['About Us', 'about_us', '-about', 'about--us', '../etc', ''])->throws(ValidationException::class);

test('unknown top-level fields are rejected', function () {
    $this->drafts->create($this->editor, Page::class, pageInput(['body_html' => '<script>alert(1)</script>']));
})->throws(ValidationException::class);

test('concurrent edits are detected instead of overwriting each other', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $seenByBoth = $page->fresh()->lock_version;

    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'First editor']), $seenByBoth);

    expect(fn () => $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Second editor']), $seenByBoth))
        ->toThrow(ContentConflictException::class);
    expect($page->fresh()->draftVersion->get('title'))->toBe('First editor');
});

test('restoring a revision creates a new draft without touching the live page', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput(['title' => 'Original']));
    $original = $page->draftVersion;
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Changed']), $page->fresh()->lock_version);
    $live = $this->publisher->publish($this->editor, $page->fresh());

    $restored = $this->drafts->restoreRevision($this->editor, $page->fresh(), $original, $page->fresh()->lock_version);

    $page->refresh();
    expect($restored->version_number)->toBe(3)
        ->and($restored->restored_from_id)->toBe($original->id)
        ->and($restored->get('title'))->toBe('Original')
        ->and($page->draft_version_id)->toBe($restored->id)
        ->and($page->published_version_id)->toBe($live->id)
        ->and($page->publishedVersion->get('title'))->toBe('Changed');
});

test('a revision from another item cannot be restored', function () {
    $a = $this->drafts->create($this->editor, Page::class, pageInput());
    $b = $this->drafts->create($this->editor, Page::class, pageInput(['slug' => 'b']));

    $this->drafts->restoreRevision($this->editor, $a, $b->draftVersion, $a->lock_version);
})->throws(InvalidArgumentException::class);

test('unpublishing removes the page from public view but keeps history', function () {
    Event::fake([ContentUnpublished::class]);
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->publish($this->editor, $page);

    $this->publisher->unpublish($this->editor, $page->fresh());

    $page->refresh();
    expect($page->isLive())->toBeFalse()
        ->and($page->published_slug)->toBeNull()
        ->and(Page::live()->count())->toBe(0)
        ->and($page->versions()->count())->toBe(1);
    Event::assertDispatched(ContentUnpublished::class);
});

test('archiving takes content offline and unarchiving returns it as a draft', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->publish($this->editor, $page);

    $this->publisher->archive($this->editor, $page->fresh());
    expect($page->fresh()->state())->toBe(ContentState::Archived)
        ->and($page->fresh()->isLive())->toBeFalse();

    $this->publisher->unarchive($this->editor, $page->fresh());
    expect($page->fresh()->state())->toBe(ContentState::Draft)
        ->and($page->fresh()->isLive())->toBeFalse();
});

test('deleting content unpublishes it, frees its URL and can be undone', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->publish($this->editor, $page);

    $this->publisher->trash($this->editor, $page->fresh());

    expect(Page::find($page->id))->toBeNull()
        ->and(Page::withTrashed()->find($page->id)->published_slug)->toBeNull()
        ->and(ContentVersion::where('versionable_id', $page->id)->count())->toBe(1);

    $this->publisher->restoreTrashed($this->editor, Page::withTrashed()->find($page->id));
    expect(Page::find($page->id)->isLive())->toBeFalse();
});

test('deleted content cannot be published', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->trash($this->editor, $page);

    $this->publisher->publish($this->editor, Page::withTrashed()->find($page->id));
})->throws(InvalidWorkflowTransition::class);

test('the review workflow is independent of the live version', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->publish($this->editor, $page);
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Proposed']), $page->fresh()->lock_version);

    $this->workflow->submitForReview($this->editor, $page->fresh());
    expect($page->fresh()->state())->toBe(ContentState::InReview)
        ->and($page->fresh()->isLive())->toBeTrue();

    $this->workflow->approve($this->editor, $page->fresh());
    expect($page->fresh()->draft_status)->toBe(DraftStatus::Approved);

    $this->workflow->returnToDraft($this->editor, $page->fresh(), 'Needs a better title');
    expect($page->fresh()->draft_status)->toBe(DraftStatus::Draft)
        ->and(AuditEvent::where('action', 'content.returned_to_draft')->first()->properties)->toBe(['note' => 'Needs a better title']);
});

test('editing a draft in review sends it back to draft', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->workflow->submitForReview($this->editor, $page->fresh());

    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Edited']), $page->fresh()->lock_version);

    expect($page->fresh()->draft_status)->toBe(DraftStatus::Draft);
});

test('invalid workflow transitions are rejected', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());

    $this->workflow->approve($this->editor, $page);
})->throws(InvalidWorkflowTransition::class);

test('nothing can be submitted for review when the draft is already live', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->publish($this->editor, $page);

    $this->workflow->submitForReview($this->editor, $page->fresh());
})->throws(InvalidWorkflowTransition::class);

test('duplicating creates an unpublished copy with a free slug', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->publish($this->editor, $page);

    $copy = $this->drafts->duplicate($this->editor, $page->fresh());

    expect($copy->id)->not->toBe($page->id)
        ->and($copy->draftVersion->get('slug'))->toBe('about-us-copy')
        ->and($copy->draftVersion->get('title'))->toBe('About us (copy)')
        ->and($copy->isLive())->toBeFalse();

    $second = $this->drafts->duplicate($this->editor, $page->fresh());
    expect($second->draftVersion->get('slug'))->toBe('about-us-copy-2');
});

test('password-protected content stores only a hash and keeps it across edits and copies', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput(['visibility' => 'password', 'password' => 'correct horse']));

    $hash = $page->draftVersion->get('password_hash');
    expect($hash)->not->toBeNull()
        ->and(json_encode($page->draftVersion->content))->not->toContain('correct horse')
        ->and(Hash::check('correct horse', $hash))->toBeTrue();

    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['visibility' => 'password', 'title' => 'Edited']), $page->fresh()->lock_version);
    expect($page->fresh()->draftVersion->get('password_hash'))->toBe($hash);

    $copy = $this->drafts->duplicate($this->editor, $page->fresh());
    expect($copy->draftVersion->get('password_hash'))->toBe($hash);
});

test('password-protected content requires a password', function () {
    $this->drafts->create($this->editor, Page::class, pageInput(['visibility' => 'password']));
})->throws(ValidationException::class);

test('taxonomy relations only reflect the published version', function () {
    $news = Category::factory()->create();
    $guides = Category::factory()->create();
    $post = $this->drafts->create($this->editor, Post::class, postInput(['category_ids' => [$news->id]]));

    expect($news->posts()->count())->toBe(0);

    $this->publisher->publish($this->editor, $post);
    expect($news->posts()->count())->toBe(1);

    $this->drafts->saveDraft($this->editor, $post->fresh(), postInput(['category_ids' => [$guides->id]]), $post->fresh()->lock_version);
    expect($news->posts()->count())->toBe(1)
        ->and($guides->posts()->count())->toBe(0);

    $this->publisher->unpublish($this->editor, $post->fresh());
    expect($news->posts()->count())->toBe(0);
});

test('unlisted and protected content is live but not listed', function () {
    $public = $this->drafts->create($this->editor, Post::class, postInput());
    $unlisted = $this->drafts->create($this->editor, Post::class, postInput(['slug' => 'unlisted', 'visibility' => 'unlisted']));
    $protected = $this->drafts->create($this->editor, Post::class, postInput(['slug' => 'secret', 'visibility' => 'password', 'password' => 'long enough']));

    foreach ([$public, $unlisted, $protected] as $post) {
        $this->publisher->publish($this->editor, $post);
    }

    expect(Post::live()->count())->toBe(3)
        ->and(Post::listed()->pluck('id')->all())->toBe([$public->id]);
});

test('referenced media must exist', function () {
    $this->drafts->create($this->editor, Page::class, pageInput(['featured_image_id' => 999]));
})->throws(ValidationException::class);

test('audit events never contain password hashes', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput(['visibility' => 'password', 'password' => 'correct horse']));
    $this->publisher->publish($this->editor, $page);

    $logged = AuditEvent::all()->pluck('properties')->toJson();

    expect($logged)->not->toContain('$2y$')->not->toContain('correct horse');
});
