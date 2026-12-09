<?php

use App\Models\Setting;
use Inertia\Testing\AssertableInertia as Assert;

function rebrandMigration(): object
{
    return require database_path('migrations/2026_12_09_200001_rebrand_default_site_settings.php');
}

function storeSiteSetting(string $key, string $value): void
{
    Setting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'string', 'group' => 'siteSettings']);
}

test('the landing page renders with the Chikaima Press branding', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('/favicon.svg', false)
        ->assertDontSee('fonts.bunny.net', false)
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->has('features.registration'));
});

test('the rebrand migration replaces untouched starter defaults', function () {
    storeSiteSetting('site.name', 'Chikaima Press');
    storeSiteSetting('site.url', 'saasphp.com');
    storeSiteSetting('site.description', 'Chikaima Press is a powerful SaaS application framework.');

    rebrandMigration()->up();

    expect(Setting::getValue('site.name'))->toBe('Chikaima Press')
        ->and(Setting::getValue('site.url'))->toBe('press.chikaima.com')
        ->and(Setting::getValue('site.description'))->toBe('Chikaima Press is a flexible website platform for businesses, portfolios, products and personal sites.');

    rebrandMigration()->down();

    expect(Setting::getValue('site.name'))->toBe('Chikaima Press')
        ->and(Setting::getValue('site.url'))->toBe('saasphp.com');
});

test('the rebrand migration keeps values an administrator has changed', function () {
    storeSiteSetting('site.name', 'My Studio');
    storeSiteSetting('site.url', 'studio.example.com');

    rebrandMigration()->up();

    expect(Setting::getValue('site.name'))->toBe('My Studio')
        ->and(Setting::getValue('site.url'))->toBe('studio.example.com');
});
