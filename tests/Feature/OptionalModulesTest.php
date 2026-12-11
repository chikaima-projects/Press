<?php

use App\Models\Setting;
use App\Models\User;
use App\Support\Features;

function setFeature(string $key, bool $enabled): void
{
    Setting::updateOrCreate(
        ['key' => $key],
        ['value' => $enabled ? 'true' : 'false', 'type' => 'boolean', 'group' => 'features']
    );
}

test('modules fall back to their documented defaults when no setting is stored', function () {
    expect(Features::enabled(Features::BLOG))->toBeTrue()
        ->and(Features::enabled(Features::NEWSLETTER))->toBeFalse()
        ->and(Features::enabled(Features::MAGIC_LINK))->toBeTrue()
        ->and(Features::module('unknown'))->toBeFalse();
});

test('billing requires both the install switch and the admin toggle', function () {
    config()->set('billing.enabled', true);
    setFeature(Features::BILLING, true);
    expect(Features::billing())->toBeTrue();

    setFeature(Features::BILLING, false);
    expect(Features::billing())->toBeFalse();

    setFeature(Features::BILLING, true);
    config()->set('billing.enabled', false);
    expect(Features::billing())->toBeFalse();
});

test('disabling billing hides new purchases but keeps subscription management and webhooks', function () {
    setFeature(Features::BILLING, false);
    config()->set('services.stripe.webhook_secret', 'whsec_test');

    $user = User::factory()->create();

    $this->get(route('pricing.show'))->assertNotFound();
    $this->actingAs($user)->get(route('checkout.show'))->assertNotFound();
    $this->actingAs($user)->post(route('subscribe'))->assertNotFound();

    $this->actingAs($user)->get(route('subscriptions.index'))->assertOk();

    // Reaches the controller (rejected for a missing signature, not 404).
    $this->post(route('webhooks.stripe'), [])->assertStatus(400);
});

test('billing navigation flag follows the admin toggle', function () {
    setFeature(Features::BILLING, false);

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('modules.billing.enabled', false)
            ->where('features.billing', false));
});

test('magic link routes return 404 when the module is switched off', function () {
    setFeature(Features::MAGIC_LINK, false);

    $this->get(route('magic.login'))->assertNotFound();
    $this->post(route('magic.send'), ['email' => 'someone@example.com'])->assertNotFound();
});

test('magic link routes are available when the module is switched on', function () {
    setFeature(Features::MAGIC_LINK, true);

    $this->get(route('magic.login'))->assertRedirect(route('login', ['mode' => 'email']));
});

test('feature flags shared with the browser contain no credentials', function () {
    Setting::updateOrCreate(['key' => 'social.google.client_id'], ['value' => 'public-id', 'type' => 'string', 'group' => 'social']);
    Setting::updateOrCreate(['key' => 'social.google.client_secret'], ['value' => 'top-secret', 'type' => 'string', 'group' => 'social']);

    $response = $this->get('/login');

    $response->assertInertia(fn ($page) => $page->where('features.social_providers', ['google']));
    expect($response->getContent())->not->toContain('top-secret');
});

test('appearance settings are unavailable when dark mode is switched off', function () {
    setFeature(Features::DARK_MODE, false);

    $this->actingAs(User::factory()->create())
        ->get(route('settings.appearance'))
        ->assertNotFound();
});
