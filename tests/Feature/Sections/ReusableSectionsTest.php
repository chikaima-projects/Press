<?php

use App\Filament\Content\BlockForm;
use App\Filament\Resources\ReusableSectionResource\Pages\CreateReusableSection;
use App\Filament\Resources\ReusableSectionResource\Pages\EditReusableSection;
use App\Models\ContentVersion;
use App\Models\Media;
use App\Models\Page;
use App\Models\ReusableSection;
use App\Services\Content\ContentPublisher;
use App\Services\Content\ReusableSections;
use App\Services\Media\MediaUsage;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->admin = cmsUser('administrator');
    $this->sections = app(ReusableSections::class);
});

function promo(string $heading = 'Big sale'): array
{
    return [['type' => 'call_to_action', 'data' => ['variant' => 'centered', 'heading' => $heading, 'buttons' => [['label' => 'Shop', 'url' => '/shop', 'style' => 'primary']]]]];
}

function pageShowing(ReusableSection $section, string $slug = 'home-page'): Page
{
    return publishContent(Page::class, pageInput(['slug' => $slug, 'blocks' => [
        ['type' => 'rich_text', 'data' => ['content' => richText('Intro')]],
        ['type' => 'reusable_section', 'data' => ['section_id' => $section->id]],
    ]]));
}

test('a page shows the section only once it is published, and every publish updates it', function () {
    $section = $this->sections->create($this->admin, 'Promo', promo());
    pageShowing($section);

    $this->get('/home-page')->assertInertia(fn (Assert $page) => $page->has('page.blocks', 1));

    $section = $this->sections->publish($this->admin, $section, $section->lock_version);

    $this->get('/home-page')->assertInertia(fn (Assert $page) => $page
        ->where('page.blocks.1.type', 'reusable_section')
        ->where('page.blocks.1.data.blocks.0.type', 'call_to_action')
        ->where('page.blocks.1.data.blocks.0.data.heading', 'Big sale'));

    $section = $this->sections->saveDraft($this->admin, $section, 'Promo', promo('Bigger sale'), $section->lock_version);

    // Drafts do not reach the website.
    $this->get('/home-page')->assertInertia(fn (Assert $page) => $page->where('page.blocks.1.data.blocks.0.data.heading', 'Big sale'));

    $this->sections->publish($this->admin, $section, $section->lock_version);

    $this->get('/home-page')->assertInertia(fn (Assert $page) => $page->where('page.blocks.1.data.blocks.0.data.heading', 'Bigger sale'));
});

test('a section cannot show itself, directly or through another section', function () {
    $a = $this->sections->create($this->admin, 'A', promo());
    $b = $this->sections->create($this->admin, 'B', [['type' => 'reusable_section', 'data' => ['section_id' => $a->id]]]);

    expect(fn () => $this->sections->saveDraft($this->admin, $a, 'A', [['type' => 'reusable_section', 'data' => ['section_id' => $a->id]]], $a->lock_version))
        ->toThrow(ValidationException::class);

    expect(fn () => $this->sections->saveDraft($this->admin, $a->fresh(), 'A', [['type' => 'reusable_section', 'data' => ['section_id' => $b->id]]], $a->fresh()->lock_version))
        ->toThrow(ValidationException::class, 'A section cannot show itself');
});

test('a loop in stored data never recurses on the website', function () {
    $a = $this->sections->create($this->admin, 'A', promo());
    $a = $this->sections->publish($this->admin, $a, $a->lock_version);

    // A loop written straight to the database, past the service's check.
    ContentVersion::query()->whereKey($a->published_version_id)->update(['content' => json_encode(['title' => 'A', 'blocks' => [
        ['id' => 'x1', 'type' => 'reusable_section', 'version' => 1, 'data' => ['section_id' => $a->id], 'settings' => []],
    ]])]);

    pageShowing($a);

    $this->get('/home-page')->assertOk();
});

test('reusable sections only go at the top level of a page', function () {
    $section = $this->sections->create($this->admin, 'Promo', promo());

    expect(fn () => publishContent(Page::class, pageInput(['blocks' => [
        ['type' => 'section', 'data' => ['variant' => 'single', 'columns' => [['blocks' => [['type' => 'reusable_section', 'data' => ['section_id' => $section->id]]]]]]],
    ]])))->toThrow(ValidationException::class);
});

test('usage lists live and draft pages, and live use blocks deletion', function () {
    $section = $this->sections->create($this->admin, 'Promo', promo());
    $page = pageShowing($section);

    expect($this->sections->usage($section))->toHaveCount(1)
        ->and($this->sections->usage($section)[0])->toMatchArray(['kind' => 'Page', 'title' => 'About us', 'live' => true]);

    expect(fn () => $this->sections->delete($this->admin, $section))->toThrow(ValidationException::class, 'About us');

    app(ContentPublisher::class)->unpublish(cmsUser('editor'), $page);
    expect($this->sections->usage($section)[0]['live'])->toBeFalse();

    $this->sections->delete($this->admin, $section);

    expect(ReusableSection::query()->count())->toBe(0)
        ->and(ContentVersion::query()->where('versionable_type', ReusableSection::MORPH)->count())->toBe(0);
});

test('a section with id 1 is not counted as used by section 10', function () {
    $one = $this->sections->create($this->admin, 'One', promo());
    foreach (range(2, 10) as $i) {
        $last = $this->sections->create($this->admin, "S{$i}", promo());
    }
    pageShowing($last);

    expect($this->sections->usage($one))->toBe([])
        ->and($this->sections->usage($last))->toHaveCount(1);
});

test('duplicating makes an unpublished copy with fresh block IDs', function () {
    $section = $this->sections->create($this->admin, 'Promo', promo());
    $copy = $this->sections->duplicate($this->admin, $section);

    expect($copy->name)->toBe('Copy of Promo')
        ->and($copy->isLive())->toBeFalse()
        ->and($copy->draftVersion->get('blocks.0.data.heading'))->toBe('Big sale')
        ->and($copy->draftVersion->get('blocks.0.id'))->not->toBe($section->draftVersion->get('blocks.0.id'));
});

test('detaching gives a local copy of the blocks', function () {
    $section = $this->sections->create($this->admin, 'Promo', promo());
    $section = $this->sections->publish($this->admin, $section, $section->lock_version);

    $blocks = $this->sections->detachedBlocks($section);

    expect($blocks)->toHaveCount(1)
        ->and($blocks[0]['type'])->toBe('call_to_action')
        ->and($blocks[0])->not->toHaveKey('id');
});

test('restoring a version makes it the draft', function () {
    $section = $this->sections->create($this->admin, 'Promo', promo());
    $first = $section->draftVersion;
    $section = $this->sections->saveDraft($this->admin, $section, 'Promo', promo('Changed'), $section->lock_version);

    $section = $this->sections->restore($this->admin, $section, $first, $section->lock_version);

    expect($section->draftVersion->get('blocks.0.data.heading'))->toBe('Big sale')
        ->and($section->versions()->count())->toBe(3);
});

test('media used in a section is listed as in use', function () {
    $media = Media::factory()->create();
    $section = $this->sections->create($this->admin, 'Gallery', [['type' => 'image', 'data' => ['media_id' => $media->id]]]);

    $usage = app(MediaUsage::class)->for($media->fresh());

    expect($usage)->toHaveCount(1)
        ->and($usage[0]['kind'])->toBe('Reusable section')
        ->and($usage[0]['title'])->toBe('Gallery');
});

test('the draft can be previewed by people who manage sections only', function () {
    $section = $this->sections->create($this->admin, 'Promo', promo());

    $this->actingAs($this->admin)->get(route('website.section-preview', $section))->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page->component('website/section-preview')->where('blocks.0.data.heading', 'Big sale'));

    $this->actingAs(cmsUser('editor'))->get(route('website.section-preview', $section))->assertForbidden();
});

test('administrators create, edit and publish sections in the admin; editors cannot', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateReusableSection::class)
        ->fillForm(['name' => 'Footer promo'])
        ->set('data.blocks', app(BlockForm::class)->toForm(promo()))
        ->call('create')
        ->assertHasNoFormErrors();

    $section = ReusableSection::query()->sole();

    Livewire::test(EditReusableSection::class, ['record' => $section->getRouteKey()])
        ->assertSee('Not used anywhere yet')
        ->fillForm(['name' => 'Footer promo v2'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->callAction('publish');

    expect($section->fresh()->name)->toBe('Footer promo v2')
        ->and($section->fresh()->isLive())->toBeTrue();

    $this->actingAs(cmsUser('editor'))->get('/admin/reusable-sections')->assertForbidden();
});

test('old versions are pruned but the live one is kept', function () {
    $section = $this->sections->create($this->admin, 'Promo', promo('First'));
    $section = $this->sections->publish($this->admin, $section, $section->lock_version);
    $live = $section->published_version_id;

    foreach (range(1, ReusableSections::KEEP_VERSIONS + 3) as $i) {
        $section = $this->sections->saveDraft($this->admin, $section, 'Promo', promo("Edit {$i}"), $section->lock_version);
    }

    expect($section->versions()->count())->toBe(ReusableSections::KEEP_VERSIONS + 2) // plus the live and draft versions
        ->and(ContentVersion::query()->whereKey($live)->exists())->toBeTrue();
});
