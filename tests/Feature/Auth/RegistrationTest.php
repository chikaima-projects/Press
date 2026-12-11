<?php

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('registration screen can be rendered', function () {
    Setting::updateOrCreate(
        ['key' => 'features.enable_registration'],
        ['value' => true, 'type' => 'boolean', 'group' => 'features']
    );

    // One page for signing in and signing up: /register opens its Create account tab.
    $this->get('/register')->assertRedirect(route('login', ['mode' => 'register']));

    $this->get(route('login', ['mode' => 'register']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('auth/login')->where('mode', 'register'));
});

test('new users can register', function () {
    Setting::updateOrCreate(
        ['key' => 'features.enable_registration'],
        ['value' => true, 'type' => 'boolean', 'group' => 'features']
    );

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect('/');
});

test('new users cannot register when registration is disabled', function () {
    Setting::updateOrCreate(
        ['key' => 'features.enable_registration'],
        ['value' => false, 'type' => 'boolean', 'group' => 'features']
    );

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
    $this->assertDatabaseMissing('users', [
        'email' => 'test@example.com',
    ]);
});

test('registration requires an email address', function () {
    Setting::updateOrCreate(
        ['key' => 'features.enable_registration'],
        ['value' => true, 'type' => 'boolean', 'group' => 'features']
    );

    $response = $this->post('/register', [
        'name' => 'Phone Only',
        'phone' => '1234567890',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
    $this->assertDatabaseMissing('users', ['name' => 'Phone Only']);
});
