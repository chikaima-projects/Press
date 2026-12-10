<?php

use App\Filament\Pages\Design;
use App\Filament\Pages\ThemePresets as ThemePresetsPage;
use App\Models\ThemePreset;
use App\Services\Design\SiteDesignService;
use App\Services\Design\ThemePresetLibrary;
use App\Services\Design\ThemePresets;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(cmsUser('administrator'));
});

test('the presets page sits under Design and shows every preset as a card', function () {
    expect(ThemePresetsPage::getNavigationParentItem())->toBe(Design::getNavigationLabel());

    $page = Livewire::test(ThemePresetsPage::class)
        ->assertOk()
        ->assertSee(['Clean', 'Editorial', 'Bold', 'Minimal', 'Fraunces (serif)', 'Make it yours']);

    $cards = collect($page->instance()->presetCards())->keyBy('key');
    expect($cards['clean']['current'])->toBeTrue()
        ->and($cards['bold']['current'])->toBeFalse();
});

test('choosing a preset asks first, then puts it in the design draft without publishing', function () {
    $design = app(SiteDesignService::class);
    $published = $design->published()['theme']['preset'];

    Livewire::test(ThemePresetsPage::class)
        ->mountAction(TestAction::make('applyPreset')->arguments(['preset' => 'editorial']))
        ->assertMountedActionModalSee(['Use the Editorial theme?', 'visitors see nothing until you publish'])
        ->callMountedAction()
        ->assertNotified();

    expect($design->draft()['theme']['preset'])->toBe('editorial')
        ->and($design->draft()['theme']['colors']['light']['primary'])->toBe(ThemePresets::get('editorial')['colors']['light']['primary'])
        ->and($design->published()['theme']['preset'])->toBe($published);
});

test('a changed theme is marked, and the warning says your changes would be lost', function () {
    $design = app(SiteDesignService::class);
    $draft = $design->draft();
    $draft['theme']['colors']['light']['primary'] = '#123456';
    $design->saveDraft(auth()->user(), $draft, $design->state()->lock_version);

    $page = Livewire::test(ThemePresetsPage::class);
    expect(collect($page->instance()->presetCards())->firstWhere('key', 'clean')['changed'])->toBeTrue();

    $page->mountAction(TestAction::make('applyPreset')->arguments(['preset' => 'bold']))
        ->assertMountedActionModalSee('Your own changes to the current theme will be lost');
});

test('the current theme is saved as a preset, which can then be deleted from its card', function () {
    $page = Livewire::test(ThemePresetsPage::class)
        ->callAction('savePreset', ['name' => 'Launch'])
        ->assertHasNoActionErrors();

    $preset = ThemePreset::query()->sole();
    $key = ThemePresetLibrary::SAVED.$preset->getKey();

    expect(app(SiteDesignService::class)->draft()['theme']['preset'])->toBe($key);
    $page->assertSee('Delete the Launch preset');

    $page->callAction(TestAction::make('deletePreset')->arguments(['preset' => $key]));
    expect(ThemePreset::query()->count())->toBe(0);
});

test('only people who edit the design can open the presets page', function () {
    $this->actingAs(cmsUser('editor'));

    expect(ThemePresetsPage::canAccess())->toBeFalse();
});
