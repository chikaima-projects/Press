<?php

use App\Models\ContentVersion;
use App\Models\Page;
use App\Models\PreviewToken;
use App\Models\User;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use App\Services\Content\PreviewTokenService;
use App\Services\Content\RevisionPruner;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->editor = cmsUser('editor');
    $this->drafts = app(ContentDraftService::class);
    $this->previews = app(PreviewTokenService::class);
});

afterEach(fn () => Carbon::setTestNow());

function pageWithVersions(ContentDraftService $drafts, User $editor, int $count): Page
{
    $page = $drafts->create($editor, Page::class, pageInput(['title' => 'v1']));

    for ($i = 2; $i <= $count; $i++) {
        $drafts->saveDraft($editor, $page->fresh(), pageInput(['title' => "v{$i}"]), $page->fresh()->lock_version);
    }

    return $page->fresh();
}

test('a preview link grants access to exactly one version', function () {
    $page = pageWithVersions($this->drafts, $this->editor, 2);

    ['token' => $token, 'preview' => $preview] = $this->previews->create($this->editor, $page);

    expect($this->previews->resolve($token)->id)->toBe($page->draft_version_id)
        ->and($preview->token_hash)->not->toBe($token)
        ->and(PreviewToken::where('token_hash', $token)->exists())->toBeFalse();

    // A later edit does not change what the link shows.
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'v3']), $page->fresh()->lock_version);
    expect($this->previews->resolve($token)->get('title'))->toBe('v2');
});

test('preview links expire', function () {
    $page = pageWithVersions($this->drafts, $this->editor, 1);
    ['token' => $token] = $this->previews->create($this->editor, $page, ttlHours: 1);

    Carbon::setTestNow(now()->addHour()->addSecond());

    expect($this->previews->resolve($token))->toBeNull();
});

test('preview links can be revoked', function () {
    $page = pageWithVersions($this->drafts, $this->editor, 1);
    ['token' => $token, 'preview' => $preview] = $this->previews->create($this->editor, $page);

    $this->previews->revoke($this->editor, $preview);

    expect($this->previews->resolve($token))->toBeNull();
});

test('preview lifetime is capped', function () {
    config()->set('cms.preview.max_ttl_hours', 48);
    $page = pageWithVersions($this->drafts, $this->editor, 1);

    ['preview' => $preview] = $this->previews->create($this->editor, $page, ttlHours: 10_000);

    expect((int) round(now()->diffInHours($preview->expires_at)))->toBe(48);
});

test('unknown tokens resolve to nothing', function () {
    expect($this->previews->resolve('not-a-real-token'))->toBeNull();
});

test('only users who can edit the content can create preview links', function () {
    $page = pageWithVersions($this->drafts, $this->editor, 1);

    $this->previews->create(cmsUser('author'), $page);
})->throws(AuthorizationException::class);

test('pruning keeps the newest revisions and every protected version', function () {
    $page = pageWithVersions($this->drafts, $this->editor, 3);
    $published = app(ContentPublisher::class)->publish($this->editor, $page); // v3
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'v4']), $page->fresh()->lock_version);
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'v5']), $page->fresh()->lock_version);

    $v1 = ContentVersion::where('versionable_id', $page->id)->where('version_number', 1)->first();
    ['token' => $token] = $this->previews->create($this->editor, $page->fresh(), $v1);

    $deleted = app(RevisionPruner::class)->prune(keep: 1);

    $remaining = ContentVersion::where('versionable_id', $page->id)->orderBy('version_number')->pluck('version_number')->all();

    // v5 is the draft (and newest), v3 is published, v1 has an active preview link.
    expect($remaining)->toBe([1, 3, 5])
        ->and($deleted)->toBe(2)
        ->and($page->fresh()->published_version_id)->toBe($published->id)
        ->and($this->previews->resolve($token)->id)->toBe($v1->id);
});

test('pruning keeps the scheduled version', function () {
    $page = pageWithVersions($this->drafts, $this->editor, 1);
    $scheduled = app(ContentPublisher::class)->schedule($this->editor, $page, now()->addDay());
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'v2']), $page->fresh()->lock_version);
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'v3']), $page->fresh()->lock_version);

    app(RevisionPruner::class)->prune(keep: 1);

    expect(ContentVersion::find($scheduled->id))->not->toBeNull()
        ->and(ContentVersion::where('versionable_id', $page->id)->count())->toBe(2);
});

test('pruning can be run from the command line', function () {
    pageWithVersions($this->drafts, $this->editor, 4);

    $this->artisan('content:prune-revisions', ['--keep' => 2])
        ->expectsOutputToContain('Deleted 2 old revision(s).')
        ->assertSuccessful();
});
