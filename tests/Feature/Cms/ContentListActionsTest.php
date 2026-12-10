<?php

use App\Filament\Resources\PageResource;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Filament\Resources\PostResource\Pages\ListPosts;
use App\Models\Page;
use App\Models\Post;
use App\Services\Content\ContentDraftService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('clicking a row edits it, and View opens the live page in a new tab', function () {
    $this->actingAs(cmsUser('editor'));
    $page = publishContent(Page::class, pageInput());

    $list = Livewire::test(ListPages::class);
    $table = $list->instance()->getTable();

    expect($table->getRecordUrl($page))->toBe(PageResource::getUrl('edit', ['record' => $page]))
        ->and($table->getRecordAction($page))->toBeNull();

    $list->assertActionHasUrl(TestAction::make('viewLive')->table($page), url('/about-us'))
        ->assertActionShouldOpenUrlInNewTab(TestAction::make('viewLive')->table($page));
});

test('posts are trashed in bulk and come back from the trash as drafts', function () {
    $this->actingAs(cmsUser('editor'));
    $one = publishContent(Post::class, postInput());
    $two = publishContent(Post::class, postInput(['title' => 'Second', 'slug' => 'second']));

    Livewire::test(ListPosts::class)
        ->selectTableRecords([$one, $two])
        ->callAction(TestAction::make('trash')->table()->bulk())
        ->assertNotified('2 items moved to the trash');

    expect(Post::query()->count())->toBe(0)
        ->and(Post::withTrashed()->count())->toBe(2);
    $this->get('/blog/first-post')->assertNotFound();

    Livewire::test(ListPosts::class)
        ->filterTable('trashed', true)
        ->selectTableRecords([$one, $two])
        ->callAction(TestAction::make('restore')->table()->bulk());

    expect(Post::query()->count())->toBe(2)
        ->and($one->fresh()->isLive())->toBeFalse();
});

test('pages are published, unpublished and archived in bulk, skipping what does not fit', function () {
    $this->actingAs(cmsUser('editor'));
    $draft = app(ContentDraftService::class)->create(cmsUser('editor'), Page::class, pageInput(['title' => 'Draft', 'slug' => 'draft']));
    $live = publishContent(Page::class, pageInput());

    Livewire::test(ListPages::class)
        ->selectTableRecords([$draft, $live])
        ->callAction(TestAction::make('unpublish')->table()->bulk())
        ->assertNotified('1 item taken offline');

    expect($live->fresh()->isLive())->toBeFalse();

    Livewire::test(ListPages::class)
        ->selectTableRecords([$draft, $live])
        ->callAction(TestAction::make('publish')->table()->bulk());

    expect($draft->fresh()->isLive())->toBeTrue()->and($live->fresh()->isLive())->toBeTrue();

    Livewire::test(ListPages::class)
        ->selectTableRecords([$draft])
        ->callAction(TestAction::make('archive')->table()->bulk());

    expect($draft->fresh()->isArchived())->toBeTrue();
});

test('people without the right permission have their items skipped', function () {
    $author = cmsUser('author');
    $post = app(ContentDraftService::class)->create($author, Post::class, postInput());
    $this->actingAs($author);

    Livewire::test(ListPosts::class)
        ->selectTableRecords([$post])
        ->callAction(TestAction::make('trash')->table()->bulk())
        ->assertNotified('Nothing was moved to the trash');

    expect($post->fresh()->trashed())->toBeFalse();
});
