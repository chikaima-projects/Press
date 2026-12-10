<?php

use App\Filament\Pages\SiteSettings;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Setting;
use App\Models\User;
use App\Services\Website\SiteInfo;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * Site Settings › Logo has an optional logo for dark mode, shared with the
 * website and member area next to the normal logo.
 */

function storeLogoTestSetting(string $key, string $value): void
{
    Setting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'string', 'group' => 'site']);
}

function sharedSiteProps(): array
{
    $site = app(HandleInertiaRequests::class)->share(Request::create('/'))['site'];

    return $site();
}

beforeEach(function () {
    Storage::fake('public');
    Setting::query()->whereIn('key', [SiteInfo::LOGO, SiteInfo::DARK_LOGO])->delete();
});

it('uses the bundled logo and no dark logo until one is uploaded', function () {
    expect(app(SiteInfo::class)->logo())->toBe('/logos/logo.png')
        ->and(app(SiteInfo::class)->darkLogo())->toBeNull()
        ->and(sharedSiteProps())->toMatchArray(['logo' => '/logos/logo.png', 'logo_dark' => null]);
});

it('serves uploaded logos from storage and bundled ones from public', function () {
    Storage::disk('public')->put('logos/light.png', 'x');
    Storage::disk('public')->put('logos/night.png', 'x');
    storeLogoTestSetting(SiteInfo::LOGO, 'logos/light.png');
    storeLogoTestSetting(SiteInfo::DARK_LOGO, 'logos/night.png');

    expect(sharedSiteProps())->toMatchArray(['logo' => '/storage/logos/light.png', 'logo_dark' => '/storage/logos/night.png'])
        ->and(app(SiteInfo::class)->logoUrl())->toBe(url('/storage/logos/light.png'));

    storeLogoTestSetting(SiteInfo::LOGO, 'logos/logo.png');
    storeLogoTestSetting(SiteInfo::DARK_LOGO, 'storage/logos/night.png');

    expect(sharedSiteProps())->toMatchArray(['logo' => '/logos/logo.png', 'logo_dark' => '/storage/logos/night.png']);
});

it('ignores an empty or unsafe dark logo', function (string $value) {
    storeLogoTestSetting(SiteInfo::DARK_LOGO, $value);

    expect(app(SiteInfo::class)->darkLogo())->toBeNull();
})->with(['', '   ', '../.env']);

it('saves, replaces and clears the dark logo from Site Settings', function () {
    Gate::before(fn () => true);
    $this->actingAs(User::factory()->create());

    foreach (['site.name' => 'Acme', 'site.url' => 'acme.test', 'site.description' => 'Plants', 'site.timezone' => 'UTC', 'site.language' => 'en'] as $key => $value) {
        storeLogoTestSetting($key, $value);
    }

    Livewire::test(SiteSettings::class)
        ->set('data.site.logo_dark', UploadedFile::fake()->image('night.png', 200, 80))
        ->call('submit')
        ->assertHasNoErrors();

    $first = Setting::getValue(SiteInfo::DARK_LOGO);
    expect($first)->toStartWith('logos/');
    Storage::disk('public')->assertExists($first);
    expect(sharedSiteProps()['logo_dark'])->toBe('/storage/'.$first);

    // Saving again with the stored logo in the form keeps it.
    Livewire::test(SiteSettings::class)->call('submit')->assertHasNoErrors();
    expect(Setting::getValue(SiteInfo::DARK_LOGO))->toBe($first);

    // Removing it clears the setting and the old file.
    Livewire::test(SiteSettings::class)
        ->set('data.site.logo_dark', null)
        ->call('submit')
        ->assertHasNoErrors();

    expect(app(SiteInfo::class)->darkLogo())->toBeNull();
    Storage::disk('public')->assertMissing($first);
});

it('puts the site logo and name in the email header', function () {
    Storage::disk('public')->put('logos/light.png', 'x');
    storeLogoTestSetting(SiteInfo::LOGO, 'logos/light.png');
    storeLogoTestSetting('site.name', 'Acme & Co');

    $html = (string) (new MailMessage)->line('Hello')->render();

    expect($html)->toContain('src="'.url('/storage/logos/light.png').'"')
        ->toContain('alt="Acme &amp; Co"')
        ->not->toContain('storagelogos');
});
