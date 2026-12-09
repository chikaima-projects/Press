<?php

use App\Filament\Pages\Design;
use App\Models\DesignVersion;
use App\Services\Content\Exceptions\ContentConflictException;
use App\Services\Design\Contrast;
use App\Services\Design\DesignDocument;
use App\Services\Design\SiteDesignService;
use App\Services\Design\ThemeOptions;
use App\Services\Design\ThemePresetLibrary;
use App\Services\Design\ThemePresets;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = cmsUser('administrator');
    $this->design = app(SiteDesignService::class);
});

/**
 * The default design with some values changed.
 *
 * @param  array<string, mixed>  $changes  dot paths => values
 * @return array<string, mixed>
 */
function designWith(array $changes): array
{
    $document = DesignDocument::defaults();

    foreach ($changes as $path => $value) {
        data_set($document, $path, $value);
    }

    return $document;
}

function designLock(): int
{
    return app(SiteDesignService::class)->state()->lock_version;
}

test('a saved draft does not change the live website until it is published', function () {
    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'centered', 'theme.colors.light.primary' => '#1d4ed8']), designLock());

    expect($this->design->draft()['header']['layout'])->toBe('centered')
        ->and($this->design->published()['header']['layout'])->toBe('logo_left');

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('design.header.layout', 'logo_left'));
    expect($this->get('/')->getContent())->not->toContain('#1d4ed8');

    $this->design->publish($this->admin, designLock());

    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('design.header.layout', 'centered'));
    expect($this->get('/')->getContent())->toContain('#1d4ed8');
});

test('saving the same design twice creates one version', function () {
    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'split']), designLock());
    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'split']), designLock());

    expect(DesignVersion::query()->count())->toBe(1);
});

test('a stale lock version is refused', function () {
    $lock = designLock();
    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'split']), $lock);

    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'centered']), $lock);
})->throws(ContentConflictException::class);

test('invalid designs are rejected', function (string $path, mixed $value) {
    $this->design->saveDraft($this->admin, designWith([$path => $value]), designLock());
})->throws(ValidationException::class)->with([
    'colour that is not hex' => ['theme.colors.light.primary', 'red; background: url(x)'],
    'unknown font' => ['theme.typography.body_font', 'comic-sans'],
    'unknown header layout' => ['header.layout', 'sideways'],
    'script link in a button' => ['header.primary_cta', ['label' => 'Go', 'url' => 'javascript:alert(1)']],
]);

test('discarding the draft goes back to the live design', function () {
    $this->design->publish($this->admin, designLock());
    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'minimal']), designLock());

    expect($this->design->state()->hasUnpublishedChanges())->toBeTrue();

    $this->design->discardDraft($this->admin, designLock());

    expect($this->design->state()->hasUnpublishedChanges())->toBeFalse()
        ->and($this->design->draft()['header']['layout'])->toBe('logo_left');
});

test('restoring an old version makes it the draft as a new version', function () {
    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'split']), designLock());
    $first = $this->design->state()->draftVersion;
    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'centered']), designLock());

    $state = $this->design->restore($this->admin, $first, designLock());

    expect($state->draftVersion->restored_from_id)->toBe($first->getKey())
        ->and($state->draftVersion->version_number)->toBe(3)
        ->and($this->design->draft()['header']['layout'])->toBe('split');
});

test('old versions are pruned but the draft and the live version are kept', function () {
    config(['cms.revisions.design_keep' => 2]);

    $this->design->saveDraft($this->admin, designWith(['header.layout' => 'split']), designLock());
    $this->design->publish($this->admin, designLock());
    $live = $this->design->state()->published_version_id;

    foreach (['centered', 'minimal', 'logo_left', 'split'] as $layout) {
        $this->design->saveDraft($this->admin, designWith(['header.layout' => $layout, 'header.sticky' => $layout !== 'split']), designLock());
    }

    expect(DesignVersion::query()->count())->toBe(3)
        ->and(DesignVersion::query()->whereKey($live)->exists())->toBeTrue();
});

test('every built-in preset passes the contrast checks', function () {
    foreach (array_keys(ThemePresets::names()) as $key) {
        expect(Contrast::warnings(ThemePresets::get($key)['colors']))->toBe([], "Preset {$key}");
    }
});

test('low-contrast colours are reported', function () {
    $colors = ThemePresets::get('clean')['colors'];
    $colors['light']['text'] = '#cccccc';

    expect(Contrast::warnings($colors))->not->toBe([]);
});

test('presets can be saved, duplicated and deleted', function () {
    $library = app(ThemePresetLibrary::class);
    $theme = ['preset' => 'clean', ...ThemePresets::get('bold')];

    $saved = $library->save($this->admin, 'Our brand', $theme);
    $key = ThemePresetLibrary::SAVED.$saved->getKey();

    expect($library->options())->toHaveKey($key)
        ->and($library->theme($key)['colors'])->toBe(ThemePresets::get('bold')['colors'])
        ->and($library->matches(['preset' => $key, ...ThemePresets::get('bold')]))->toBeTrue()
        ->and($library->matches(['preset' => $key, ...ThemePresets::get('clean')]))->toBeFalse();

    $copy = $library->duplicate($this->admin, 'editorial', 'Editorial copy');
    expect($library->theme(ThemePresetLibrary::SAVED.$copy->getKey())['colors'])->toBe(ThemePresets::get('editorial')['colors']);

    $library->delete($this->admin, $key);
    expect($library->theme($key))->toBeNull();
});

test('preset names must be new, and built-in presets cannot be deleted', function () {
    $library = app(ThemePresetLibrary::class);
    $theme = ['preset' => 'clean', ...ThemePresets::get('clean')];

    $library->save($this->admin, 'Ours', $theme);

    expect(fn () => $library->save($this->admin, 'Ours', $theme))->toThrow(ValidationException::class)
        ->and(fn () => $library->save($this->admin, 'clean', $theme))->toThrow(ValidationException::class)
        ->and(fn () => $library->delete($this->admin, 'clean'))->toThrow(ValidationException::class);
});

test('only designers can save presets', function () {
    app(ThemePresetLibrary::class)->save(cmsUser('editor'), 'Mine', ['preset' => 'clean', ...ThemePresets::get('clean')]);
})->throws(AuthorizationException::class);

test('the admin option labels cover exactly the allowed theme choices', function () {
    $labels = Design::optionLabels();

    foreach (ThemeOptions::choices() as $path => $allowed) {
        expect(array_map('strval', array_keys($labels[$path] ?? [])))->toEqualCanonicalizing($allowed, $path);
    }
});
