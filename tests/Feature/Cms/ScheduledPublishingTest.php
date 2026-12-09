<?php

use App\Enums\ContentState;
use App\Models\AuditEvent;
use App\Models\Page;
use App\Services\Content\ContentDraftService;
use App\Services\Content\ContentPublisher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->editor = cmsUser('editor');
    $this->drafts = app(ContentDraftService::class);
    $this->publisher = app(ContentPublisher::class);
});

afterEach(fn () => Carbon::setTestNow());

test('scheduled content is not public before its time', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->schedule($this->editor, $page, now()->addHour());

    $this->artisan('content:publish-scheduled')->assertSuccessful();

    $page->refresh();
    expect($page->isLive())->toBeFalse()
        ->and($page->state())->toBe(ContentState::Scheduled);
});

test('scheduled content is published once its time has passed', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $scheduled = $this->publisher->schedule($this->editor, $page, now()->addHour());

    Carbon::setTestNow(now()->addHour()->addSecond());
    $this->artisan('content:publish-scheduled')->assertSuccessful();

    $page->refresh();
    expect($page->published_version_id)->toBe($scheduled->id)
        ->and($page->scheduled_version_id)->toBeNull()
        ->and(AuditEvent::where('action', 'content.published_on_schedule')->whereNull('actor_id')->exists())->toBeTrue();
});

test('editing after scheduling does not change the scheduled version', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput(['title' => 'Scheduled title']));
    $scheduled = $this->publisher->schedule($this->editor, $page, now()->addMinutes(10));

    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Later edit']), $page->fresh()->lock_version);

    Carbon::setTestNow(now()->addMinutes(11));
    $this->publisher->publishDue();

    $page->refresh();
    expect($page->publishedVersion->id)->toBe($scheduled->id)
        ->and($page->publishedVersion->get('title'))->toBe('Scheduled title')
        ->and($page->draftVersion->get('title'))->toBe('Later edit')
        ->and($page->hasUnpublishedChanges())->toBeTrue();
});

test('running the publisher repeatedly is idempotent', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->schedule($this->editor, $page, now()->addMinute());

    Carbon::setTestNow(now()->addMinutes(2));

    expect($this->publisher->publishDue())->toBe(['published' => 1, 'failed' => 0])
        ->and($this->publisher->publishDue())->toBe(['published' => 0, 'failed' => 0])
        ->and(AuditEvent::where('action', 'content.published_on_schedule')->count())->toBe(1);
});

test('overdue publications are recovered after an outage', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->schedule($this->editor, $page, now()->addMinute());

    // The scheduler was down for a day.
    Carbon::setTestNow(now()->addDay());
    $this->publisher->publishDue();

    expect($page->fresh()->isLive())->toBeTrue();
});

test('the previous live version stays online until the scheduled one is published', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput(['title' => 'Current']));
    $current = $this->publisher->publish($this->editor, $page);
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'Next']), $page->fresh()->lock_version);
    $this->publisher->schedule($this->editor, $page->fresh(), now()->addHour());

    expect($page->fresh()->published_version_id)->toBe($current->id);
});

test('times are stored in UTC', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $lagos = Carbon::parse('2030-01-01 09:00', 'Africa/Lagos');

    $this->publisher->schedule($this->editor, $page, $lagos);

    expect($page->fresh()->scheduled_at->toIso8601String())->toBe('2030-01-01T08:00:00+00:00');
});

test('scheduling in the past is rejected', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());

    $this->publisher->schedule($this->editor, $page, now()->subMinute());
})->throws(ValidationException::class);

test('a schedule can be cancelled', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->schedule($this->editor, $page, now()->addMinute());

    $this->publisher->cancelSchedule($this->editor, $page->fresh());

    Carbon::setTestNow(now()->addMinutes(5));
    $this->publisher->publishDue();
    expect($page->fresh()->isLive())->toBeFalse();
});

test('publishing immediately cancels an older pending schedule', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput(['title' => 'Old']));
    $this->publisher->schedule($this->editor, $page, now()->addHour());
    $this->drafts->saveDraft($this->editor, $page->fresh(), pageInput(['title' => 'New']), $page->fresh()->lock_version);

    $this->publisher->publish($this->editor, $page->fresh());

    Carbon::setTestNow(now()->addHours(2));
    $this->publisher->publishDue();

    expect($page->fresh()->publishedVersion->get('title'))->toBe('New')
        ->and($page->fresh()->scheduled_version_id)->toBeNull();
});

test('a scheduled version that is no longer valid is cancelled and recorded', function () {
    $taken = $this->drafts->create($this->editor, Page::class, pageInput(['slug' => 'contact']));
    $this->publisher->trash($this->editor, $taken);

    $page = $this->drafts->create($this->editor, Page::class, pageInput(['slug' => 'contact']));
    $this->publisher->schedule($this->editor, $page, now()->addMinute());

    // The other page comes back and takes the URL first.
    $this->publisher->restoreTrashed($this->editor, Page::withTrashed()->find($taken->id));
    $this->publisher->publish($this->editor, $taken->fresh());

    Carbon::setTestNow(now()->addMinutes(2));
    $this->artisan('content:publish-scheduled')->assertFailed();

    expect($page->fresh()->isLive())->toBeFalse()
        ->and($page->fresh()->scheduled_version_id)->toBeNull()
        ->and(AuditEvent::where('action', 'content.schedule_failed')->where('subject_id', $page->id)->exists())->toBeTrue();
});

test('the command does not run twice at the same time', function () {
    $page = $this->drafts->create($this->editor, Page::class, pageInput());
    $this->publisher->schedule($this->editor, $page, now()->addMinute());
    Carbon::setTestNow(now()->addMinutes(2));

    // Another run currently holds the lock.
    $lock = Cache::lock('content:publish-scheduled', 60);
    $lock->get();

    $this->artisan('content:publish-scheduled')->assertSuccessful();
    expect($page->fresh()->isLive())->toBeFalse();

    $lock->release();
});
