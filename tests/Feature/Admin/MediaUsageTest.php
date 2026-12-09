<?php

use App\Enums\MediaVisibility;
use App\Filament\Resources\MediaResource\Pages\ManageMedia;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Services\Content\ContentDraftService;
use App\Services\Media\MediaUploader;
use App\Services\Media\MediaUsage;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->editor = cmsUser('editor');
    $this->actingAs($this->editor);
});

function usagePng(string $name = 'photo.png'): UploadedFile
{
    $image = imagecreatetruecolor(40, 30);
    ob_start();
    imagepng($image);

    return UploadedFile::fake()->createWithContent($name, (string) ob_get_clean());
}

function usagePdf(string $name = 'guide.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%âãÏÓ\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
}

function uploadMedia(UploadedFile $file, MediaVisibility $visibility = MediaVisibility::Public): Media
{
    return app(MediaUploader::class)->upload(test()->editor, $file, $visibility, 'Alt');
}

test('usage lists live, draft and older versions with the place the file is used', function () {
    $media = uploadMedia(usagePng());

    $live = publishContent(Page::class, pageInput(['title' => 'Home', 'slug' => 'home', 'featured_image_id' => $media->id]), $this->editor);
    $draft = app(ContentDraftService::class)->create($this->editor, Post::class, pageInput([
        'title' => 'Launch notes',
        'slug' => 'launch-notes',
        'blocks' => [['type' => 'gallery', 'data' => ['images' => [['media_id' => $media->id]]]]],
    ]));
    $old = publishContent(Page::class, pageInput(['title' => 'Old', 'slug' => 'old', 'featured_image_id' => $media->id]), $this->editor);
    app(ContentDraftService::class)->saveDraft($this->editor, $old, pageInput(['title' => 'Old', 'slug' => 'old']), $old->lock_version);

    $usage = collect(app(MediaUsage::class)->for($media->fresh()));

    expect($usage->pluck('state', 'title')->all())->toBe([
        'Home' => MediaUsage::LIVE,
        // The live version of "Old" still uses it; the draft no longer does.
        'Old' => MediaUsage::LIVE,
        'Launch notes' => MediaUsage::DRAFT,
    ])
        ->and($usage->firstWhere('title', 'Home')['places'])->toBe(['Featured image'])
        ->and($usage->firstWhere('title', 'Launch notes')['places'])->toBe(['Image gallery block'])
        ->and($usage->firstWhere('title', 'Launch notes')['kind'])->toBe('Post')
        ->and($usage->firstWhere('title', 'Home')['url'])->toContain('/pages/'.$live->id.'/edit')
        ->and($draft->exists)->toBeTrue();
});

test('a file used only by an older version is marked as history', function () {
    $media = uploadMedia(usagePng());
    $page = app(ContentDraftService::class)->create($this->editor, Page::class, pageInput(['featured_image_id' => $media->id]));
    app(ContentDraftService::class)->saveDraft($this->editor, $page, pageInput(), $page->fresh()->lock_version);

    $usage = app(MediaUsage::class)->for($media->fresh());

    expect($usage)->toHaveCount(1)
        ->and($usage[0]['state'])->toBe(MediaUsage::HISTORY);
});

test('nested blocks are named in the usage list', function () {
    $media = uploadMedia(usagePng());
    app(ContentDraftService::class)->create($this->editor, Page::class, pageInput(['blocks' => [[
        'type' => 'section',
        'data' => ['variant' => 'single', 'columns' => [['blocks' => [['type' => 'image', 'data' => ['media_id' => $media->id]]]]]],
    ]]]));

    expect(app(MediaUsage::class)->for($media->fresh())[0]['places'])->toBe(['Image block']);
});

test('the library shows where files are used and opens the usage list', function () {
    $media = uploadMedia(usagePng());
    $unused = uploadMedia(usagePng('spare.png'));
    publishContent(Page::class, pageInput(['title' => 'Pricing', 'featured_image_id' => $media->id]), $this->editor);

    Livewire::test(ManageMedia::class)
        ->assertTableColumnStateSet('usage', 'Pricing', $media)
        ->assertTableColumnStateSet('usage', 'Not used', $unused)
        ->mountAction(TestAction::make('usage')->table($media))
        ->assertActionMounted(TestAction::make('usage')->table($media))
        ->assertMountedActionModalSee(['Pricing', 'Featured image', 'Live']);
});

test('the not used tab lists only unreferenced files', function () {
    $media = uploadMedia(usagePng());
    $unused = uploadMedia(usagePng('spare.png'));
    app(ContentDraftService::class)->create($this->editor, Page::class, pageInput(['featured_image_id' => $media->id]));

    Livewire::test(ManageMedia::class)
        ->set('activeTab', 'unused')
        ->assertCanSeeTableRecords([$unused])
        ->assertCanNotSeeTableRecords([$media])
        ->set('activeTab', 'used')
        ->assertCanSeeTableRecords([$media])
        ->assertCanNotSeeTableRecords([$unused]);
});

test('bulk delete removes unused files and keeps files in use', function () {
    $media = uploadMedia(usagePng());
    $unused = uploadMedia(usagePng('spare.png'));
    $pdf = uploadMedia(usagePdf());
    app(ContentDraftService::class)->create($this->editor, Page::class, pageInput(['featured_image_id' => $media->id]));

    Livewire::test(ManageMedia::class)
        ->callTableBulkAction('deleteUnused', [$media, $unused, $pdf])
        ->assertNotified('2 files deleted');

    expect(Media::pluck('id')->all())->toBe([$media->id]);
});

test('bulk delete is hidden without the delete permission', function () {
    $this->actingAs(cmsUser('author'));

    Livewire::test(ManageMedia::class)->assertTableBulkActionHidden('deleteUnused');
})->skip(fn () => cmsUser('author')->hasPermissionSafely('delete_media'), 'Authors may delete media.');

test('a downloads block shows public files and hides private ones', function () {
    $pdf = uploadMedia(usagePdf('price-list.pdf'));
    $private = uploadMedia(usagePdf('secret.pdf'), MediaVisibility::Private);

    publishContent(Page::class, pageInput(['blocks' => [[
        'type' => 'files',
        'data' => ['heading' => 'Downloads', 'files' => [
            ['media_id' => $pdf->id, 'label' => 'Price list', 'description' => 'Updated monthly'],
            ['media_id' => $private->id],
        ]],
    ]]]), $this->editor);

    auth()->logout();

    $this->get('/about-us')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('page.blocks.0.type', 'files')
        ->where('page.blocks.0.data.heading', 'Downloads')
        ->has('page.blocks.0.data.files', 1)
        ->where('page.blocks.0.data.files.0.name', 'Price list')
        ->where('page.blocks.0.data.files.0.extension', 'PDF')
        ->where('page.blocks.0.data.files.0.description', 'Updated monthly'));

    expect(app(MediaUsage::class)->for($pdf->fresh())[0]['places'])->toBe(['Downloads block']);
});

test('image blocks still ignore documents', function () {
    $pdf = uploadMedia(usagePdf());

    publishContent(Page::class, pageInput(['blocks' => [['type' => 'image', 'data' => ['media_id' => $pdf->id]]]]), $this->editor);
    auth()->logout();

    $this->get('/about-us')->assertOk()->assertInertia(fn (Assert $page) => $page->has('page.blocks', 0));
});
