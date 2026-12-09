<?php

use App\Filament\Widgets\SystemHealth;
use App\Jobs\QueueHeartbeat;
use App\Services\Operations\HealthChecks;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function healthCheck(string $key): array
{
    return collect(app(HealthChecks::class)->run())->firstWhere('key', $key);
}

beforeEach(function () {
    Storage::fake('public');
    Storage::fake('local');
    config()->set('inertia.ssr.enabled', false);
});

test('database, cache and storage are checked by using them', function () {
    expect(healthCheck('database')['status'])->toBe('ok')
        ->and(healthCheck('cache')['status'])->toBe('ok')
        ->and(healthCheck('storage')['status'])->toBe('ok')
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

test('the scheduler shows as failed when its heartbeat is old', function () {
    expect(healthCheck('scheduler')['status'])->toBe('warning');

    HealthChecks::recordSchedulerHeartbeat();
    expect(healthCheck('scheduler')['status'])->toBe('ok');

    $this->travel(10)->minutes();
    expect(healthCheck('scheduler'))->toMatchArray(['status' => 'failed'])
        ->and(app(HealthChecks::class)->healthy())->toBeFalse();
});

test('the queue is checked through a heartbeat job a worker has to run', function () {
    config()->set('queue.default', 'database');
    expect(healthCheck('queue')['status'])->toBe('warning');

    (new QueueHeartbeat)->handle();
    expect(healthCheck('queue')['status'])->toBe('ok');

    $this->travel(20)->minutes();
    expect(healthCheck('queue')['status'])->toBe('failed');

    config()->set('queue.default', 'sync');
    expect(healthCheck('queue')['status'])->toBe('ok');
});

test('the rendering server is pinged only when SSR is on', function () {
    expect(healthCheck('ssr')['status'])->toBe('off');

    config()->set('inertia.ssr.enabled', true);
    Http::fake(['*/health' => Http::sequence()->push('', 200)->push('', 500)]);
    expect(healthCheck('ssr')['status'])->toBe('ok')
        ->and(healthCheck('ssr')['status'])->toBe('warning');
});

test('a check that throws reports a plain message, never the error itself', function () {
    Cache::shouldReceive('put')->andThrow(new RuntimeException('redis://secret-host:6379 refused'));
    Cache::shouldReceive('get')->andReturn(null);
    Cache::shouldReceive('forget')->andReturn(true);

    $check = healthCheck('cache');

    expect($check['status'])->toBe('failed')
        ->and($check['message'])->not->toContain('secret-host');
});

test('the command exits with an error when something failed', function () {
    HealthChecks::recordSchedulerHeartbeat();
    config()->set('queue.default', 'sync');
    $this->artisan('cms:health')->assertExitCode(0);

    $this->travel(10)->minutes();
    $this->artisan('cms:health')->assertExitCode(1);
});

test('only super admins see the dashboard panel, and the public check stays bare', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs(cmsUser('administrator'));
    expect(SystemHealth::canView())->toBeFalse();

    $this->actingAs(cmsUser('admin'));
    expect(SystemHealth::canView())->toBeTrue();
    Livewire::test(SystemHealth::class)->assertSee('System health')->assertSee('Database');

    $this->get('/up')->assertOk()->assertDontSee('Scheduler')->assertDontSee('Database');
});
