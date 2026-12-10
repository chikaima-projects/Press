<?php

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Route::middleware('web')->get('/_test/fail/{status}', fn (int $status) => abort($status));
    Route::middleware('web')->get('/_test/exception', fn () => throw new RuntimeException('Database password is hunter2'));
});

test('server errors show the branded page without exception details when debug is off', function () {
    config()->set('app.debug', false);

    $this->get('/_test/exception')
        ->assertStatus(500)
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', 500))
        ->assertDontSee('hunter2');
});

test('server errors keep the debug page while debugging', function () {
    config()->set('app.debug', true);

    $this->get('/_test/exception')->assertStatus(500)->assertDontSee('data-page="', false);
});

test('access denied and maintenance use the branded page', function (int $status) {
    config()->set('app.debug', false);

    $this->get("/_test/fail/{$status}")
        ->assertStatus($status)
        ->assertInertia(fn (Assert $page) => $page->component('error')->where('status', $status))
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
})->with([403, 503]);

test('an address no route matches still gets the site name, header and footer', function () {
    $this->get('/no/route/matches/this/address')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('error')
            ->where('status', 404)
            ->has('site.name')
            ->has('site.logo')
            ->has('design.header')
            ->has('design.footer'));
});

test('website pages share the site details on every request', function () {
    $this->get('/')->assertInertia(fn (Assert $page) => $page->has('site.name')->has('design.header')->has('analytics'));
    $this->get('/blog')->assertInertia(fn (Assert $page) => $page->has('site.name')->has('design.header'));
});
