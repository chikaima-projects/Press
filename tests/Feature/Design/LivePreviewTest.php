<?php

use App\Filament\Pages\Design;
use App\Filament\Pages\ThemePresets as ThemePresetsPage;
use App\Models\DesignVersion;
use App\Services\Design\ThemePresets;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->admin = cmsUser('administrator');
    $this->actingAs($this->admin);
});

test('a style change is swapped into the preview without saving', function () {
    Livewire::test(Design::class)
        ->set('data.theme.colors.light.primary', '#123456')
        ->assertDispatched('design-preview-changed', fn (string $name, array $params) => $params['reload'] === false
            && str_contains($params['themeCss'], '#123456'))
        ->assertSee('Showing your unsaved changes');

    expect(DesignVersion::query()->count())->toBe(0);

    $this->get('/design-preview/start?to=/');
    $this->get('/')->assertSee('#123456', false)->assertInertia(fn (Assert $page) => $page
        ->where('designPreview.label', 'your unsaved design changes'));
});

test('a header change reloads the preview with the unsaved header', function () {
    Livewire::test(Design::class)
        ->set('data.header.layout', 'split')
        ->assertDispatched('design-preview-changed', fn (string $name, array $params) => $params['reload'] === true);

    $this->get('/design-preview/start?to=/');
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('design.header.layout', 'split'));
});

test('an incomplete edit pauses the preview on the last valid version', function () {
    Livewire::test(Design::class)
        ->set('data.theme.colors.light.primary', '#12')
        ->assertNotDispatched('design-preview-changed')
        ->assertSet('previewPaused', true)
        ->assertSee('Finish the change you are making');
});

test('saving or undoing the edit puts the preview back on the saved draft', function () {
    $page = Livewire::test(Design::class)->set('data.header.layout', 'split');

    $page->call('saveDraft');
    $this->get('/design-preview/start?to=/');
    $this->get('/')->assertInertia(fn (Assert $p) => $p->where('designPreview.label', 'the draft website design'));

    $page->set('data.header.layout', 'centered')->set('data.header.layout', 'split');
    $this->get('/')->assertInertia(fn (Assert $p) => $p->where('designPreview.label', 'the draft website design'));
});

test('unsaved changes only show in the preview of the person making them', function () {
    Livewire::test(Design::class)->set('data.header.layout', 'split');

    $other = cmsUser('administrator');
    $this->actingAs($other)->get('/design-preview/start?to=/');
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('design.header.layout', 'logo_left')
        ->where('designPreview.label', 'the draft website design'));
});

test('a preset chosen on the presets page shows in the draft preview', function () {
    Livewire::test(ThemePresetsPage::class)
        ->callAction(TestAction::make('applyPreset')->arguments(['preset' => 'bold']));

    $this->get('/design-preview/start?to=/');
    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('designPreview.label', 'the draft website design'))
        ->assertSee(ThemePresets::get('bold')['colors']['light']['primary'], false);
});
