<?php

use App\Models\Setting;
use App\Support\Features;

test('signed-in members are sent to their dashboard from any admin page', function (string $url) {
    $this->actingAs(cmsUser('user'))
        ->get($url)
        ->assertRedirect(route('dashboard'))
        ->assertDontSee('Admin Panel');
})->with(['/admin', '/admin/pages', '/admin/users', '/admin/settings', '/admin/profile']);

test('the admin sign-in page sends a signed-in member away too', function () {
    $this->actingAs(cmsUser('user'));

    $this->followingRedirects()->get('/admin/login')
        ->assertOk()
        ->assertDontSee('Admin Panel');
    expect(url()->current())->toBe(route('dashboard'));
});

test('with member accounts off, a signed-in non-staff user goes to the homepage', function () {
    Setting::query()->updateOrCreate(['key' => Features::MEMBER_ACCOUNTS], ['value' => 'false', 'type' => 'boolean', 'group' => 'features']);

    $this->actingAs(cmsUser('user'))->get('/admin')->assertRedirect('/');
});

test('staff still open the admin', function (string $role) {
    $this->actingAs(cmsUser($role))->get('/admin')->assertOk();
})->with(['admin', 'administrator', 'editor', 'author']);

test('visitors who are not signed in are asked to sign in', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('the admin top bar has no search box', function () {
    $this->actingAs(cmsUser('admin'))->get('/admin')->assertOk()->assertDontSee('fi-global-search', false);
});

test('the admin logo and browser title use the site name or the product name', function (?string $siteName, string $brand) {
    Setting::query()->where('key', 'site.name')->delete();

    if ($siteName !== null) {
        Setting::query()->create(['key' => 'site.name', 'value' => $siteName, 'type' => 'string', 'group' => 'site']);
    }

    $html = $this->actingAs(cmsUser('admin'))->get('/admin')
        ->assertOk()
        ->assertSee('<span>'.$brand.'</span>', false)
        ->assertDontSee('Admin Panel')
        ->getContent();

    expect($html)->toMatch('/<title>[^<]*'.preg_quote($brand, '/').'\s*<\/title>/');
})->with([
    'default' => [null, 'Press by C'],
    'custom site name' => ['Brightline', 'Brightline'],
]);
