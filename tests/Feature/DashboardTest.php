<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get('/dashboard')->assertOk();
});

test('maintenance mode blocks regular users from the dashboard', function () {
    Setting::create([
        'key' => 'features.maintenance_mode',
        'value' => 'true',
        'type' => 'boolean',
        'group' => 'features',
    ]);

    $this->actingAs(User::factory()->create());

    $this->get('/dashboard')->assertStatus(503);
});

test('staff can use the member dashboard and settings like anyone else', function (string $role) {
    $this->actingAs(cmsUser($role));

    $this->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('auth.can_access_admin', true));

    $this->get(route('settings.profile.edit'))->assertOk();
    $this->get(route('settings.password.edit'))->assertOk();
})->with(['admin', 'administrator', 'editor', 'author']);

test('members are not offered the admin panel', function () {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page->where('auth.can_access_admin', false));
});
