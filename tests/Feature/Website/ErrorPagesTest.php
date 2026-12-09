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
