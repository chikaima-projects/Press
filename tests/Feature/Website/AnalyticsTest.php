<?php

use App\Filament\Pages\SiteSettings;
use App\Models\Page;
use App\Models\Setting;
use App\Services\Analytics\AnalyticsIntegrations;
use App\Services\Content\ContentDraftService;
use Filament\Facades\Filament;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

function analytics(): ?array
{
    return app(AnalyticsIntegrations::class)->forWebsite();
}

test('nothing is shared until a provider is chosen', function () {
    expect(analytics())->toBeNull();

    setSetting(AnalyticsIntegrations::PROVIDER, 'none');
    expect(analytics())->toBeNull();
});

test('each provider shares only its checked settings, asking for consent by default', function (string $provider, array $stored, array $shared) {
    setSetting(AnalyticsIntegrations::PROVIDER, $provider);
    foreach ($stored as $key => $value) {
        setSetting("analytics.{$provider}.{$key}", $value);
    }

    expect(analytics())->toMatchArray(['provider' => $provider, 'settings' => $shared, 'consent_required' => true]);
})->with([
    'google' => ['google', ['measurement_id' => 'g-abc123xyz'], ['measurement_id' => 'G-ABC123XYZ']],
    'plausible on its own server' => ['plausible', ['domain' => 'Example.com', 'host' => 'stats.example.com'], ['domain' => 'example.com', 'host' => 'stats.example.com']],
    'plausible cloud' => ['plausible', ['domain' => 'example.com'], ['domain' => 'example.com', 'host' => 'plausible.io']],
    'umami' => ['umami', ['website_id' => '0b8e3f4a-1c2d-4e5f-8a9b-0c1d2e3f4a5b'], ['website_id' => '0b8e3f4a-1c2d-4e5f-8a9b-0c1d2e3f4a5b', 'host' => 'cloud.umami.is']],
    'matomo' => ['matomo', ['url' => 'https://analytics.example.com/matomo', 'site_id' => '3'], ['url' => 'https://analytics.example.com/matomo/', 'site_id' => '3']],
]);

test('a setting that fails its check turns the integration off instead of reaching the page', function (string $provider, string $key, string $value) {
    setSetting(AnalyticsIntegrations::PROVIDER, $provider);
    setSetting('analytics.matomo.site_id', '1');
    setSetting('analytics.plausible.domain', 'example.com');
    setSetting("analytics.{$provider}.{$key}", $value);

    expect(analytics())->toBeNull();
})->with([
    'script in a measurement ID' => ['google', 'measurement_id', 'G-1234"><script>alert(1)</script>'],
    'not a measurement ID' => ['google', 'measurement_id', 'UA-12345-1'],
    'plain http matomo' => ['matomo', 'url', 'http://analytics.example.com/'],
    'matomo with a query' => ['matomo', 'url', 'https://analytics.example.com/?x=<b>'],
    'javascript host' => ['plausible', 'host', 'javascript:alert(1)'],
    'umami id that is not a uuid' => ['umami', 'website_id', 'abc'],
    'unknown provider' => ['facebook', 'pixel_id', '123'],
]);

test('policy links point only at published public pages', function () {
    $privacy = publishContent(Page::class, pageInput(['slug' => 'privacy']));
    $draft = app(ContentDraftService::class)->create(cmsUser('editor'), Page::class, pageInput(['slug' => 'cookies']));
    setSetting(AnalyticsIntegrations::PROVIDER, 'plausible');
    setSetting('analytics.plausible.domain', 'example.com');
    setSetting(AnalyticsIntegrations::POLICY_PAGE, (string) $privacy->id);
    setSetting(AnalyticsIntegrations::COOKIE_PAGE, (string) $draft->id);
    setSetting(AnalyticsIntegrations::CONSENT_REQUIRED, 'false');

    expect(analytics())->toMatchArray(['policy_url' => '/privacy', 'cookie_url' => null, 'consent_required' => false]);
});

test('the public site receives the configuration, and the page never contains provider scripts', function () {
    setSetting(AnalyticsIntegrations::PROVIDER, 'google');
    setSetting('analytics.google.measurement_id', 'G-TEST1234');
    publishContent(Page::class, pageInput(['slug' => 'hello']));

    $response = $this->get('/hello')->assertInertia(fn (Assert $page) => $page->where('analytics.provider', 'google')->where('analytics.settings.measurement_id', 'G-TEST1234'));

    // Scripts are added in the browser, after consent, never by the server.
    expect($response->getContent())->not->toContain('googletagmanager.com/gtag');
});

test('Site Settings checks the identifiers before saving', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    // Site Settings is for super admins.
    $this->actingAs(cmsUser('admin'));
    foreach (['site.name' => 'Acme', 'site.url' => 'acme.test', 'site.description' => 'Shop', 'site.timezone' => 'UTC', 'site.language' => 'en'] as $key => $value) {
        setSetting($key, $value);
    }

    Livewire::test(SiteSettings::class)
        ->assertSchemaStateSet(['data.privacy.consent_required' => true, 'data.analytics.provider' => 'none'])
        ->set('data.analytics.provider', 'google')
        ->set('data.analytics.google.measurement_id', '<script>')
        ->call('submit')
        ->assertHasErrors(['data.analytics.google.measurement_id']);

    expect(Setting::getValue('analytics.google.measurement_id'))->toBeNull();

    Livewire::test(SiteSettings::class)
        ->set('data.analytics.provider', 'google')
        ->set('data.analytics.google.measurement_id', 'G-ABCD1234')
        ->call('submit')
        ->assertHasNoErrors();

    expect(analytics())->toMatchArray(['provider' => 'google', 'settings' => ['measurement_id' => 'G-ABCD1234']]);
});
