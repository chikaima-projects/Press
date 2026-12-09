<?php

use App\Models\Setting;
use Inertia\Testing\AssertableInertia as Assert;

function brandingMigration(string $file): object
{
    return require database_path("migrations/{$file}.php");
}

function storeSiteSetting(string $key, string $value): void
{
    Setting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'string', 'group' => 'siteSettings']);
}

test('the landing page renders with the Press by C branding', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('/favicon.svg', false)
        ->assertDontSee('fonts.bunny.net', false)
        ->assertSee('Press by C')
        ->assertDontSee('Chikaima Press')
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->has('features.registration'));
});

test('a site still on the SaaS PHP defaults ends up as Press by C', function () {
    storeSiteSetting('site.name', 'SaaS PHP');
    storeSiteSetting('site.url', 'saasphp.com');
    storeSiteSetting('site.description', 'SaaS PHP is a powerful SaaS application framework.');

    brandingMigration('2026_12_09_200001_rebrand_default_site_settings')->up();

    expect(Setting::getValue('site.name'))->toBe('Chikaima Press')
        ->and(Setting::getValue('site.url'))->toBe('press.chikaima.com');

    brandingMigration('2026_12_10_000003_rename_product_to_press_by_c')->up();

    expect(Setting::getValue('site.name'))->toBe('Press by C')
        ->and(Setting::getValue('site.description'))->toBe('Press by C is a flexible website platform for businesses, portfolios, products and personal sites.');
});

test('the Press by C rename can be rolled back', function () {
    storeSiteSetting('site.name', 'Chikaima Press');

    $migration = brandingMigration('2026_12_10_000003_rename_product_to_press_by_c');
    $migration->up();
    expect(Setting::getValue('site.name'))->toBe('Press by C');

    $migration->down();
    expect(Setting::getValue('site.name'))->toBe('Chikaima Press');
});

test('the rebrand migrations keep values an administrator has changed', function () {
    storeSiteSetting('site.name', 'My Studio');
    storeSiteSetting('site.url', 'studio.example.com');
    storeSiteSetting('site.description', 'We make furniture.');

    brandingMigration('2026_12_09_200001_rebrand_default_site_settings')->up();
    brandingMigration('2026_12_10_000003_rename_product_to_press_by_c')->up();

    expect(Setting::getValue('site.name'))->toBe('My Studio')
        ->and(Setting::getValue('site.url'))->toBe('studio.example.com')
        ->and(Setting::getValue('site.description'))->toBe('We make furniture.');
});
