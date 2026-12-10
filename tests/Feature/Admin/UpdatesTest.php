<?php

use App\Filament\Pages\SiteSettings;
use App\Livewire\Admin\UpdatesPanel;
use App\Models\Setting;
use App\Models\SystemUpdate;
use App\Services\Updates\UpdateManager;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->admin = cmsUser('admin');

    foreach (['updates.repository' => 'acme/press-by-c', 'updates.composer_path' => PHP_BINARY, 'updates.build_assets' => 'false'] as $key => $value) {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'string', 'group' => 'updates']);
    }

    Http::fake(['api.github.com/repos/acme/press-by-c/releases/latest' => Http::response([
        'tag_name' => 'v2.0.0',
        'name' => 'Version 2',
        'body' => "## New\n- Faster pages\n<script>alert(1)</script>",
        'html_url' => 'https://github.com/acme/press-by-c/releases/tag/v2.0.0',
        'published_at' => now()->subDay()->toIso8601String(),
    ])]);
});

/**
 * Fake every command. $results maps a piece of the command line to
 * [exit code, output]; anything else succeeds with no output.
 *
 * @param  array<string, array{0: int, 1?: string}>  $results
 */
function fakeCommands(array $results = []): void
{
    $defaults = [
        'describe --tags --abbrev=0' => [0, 'v1.4.0'],
        'describe --tags --always' => [0, 'v1.4.0'],
        'rev-parse --is-inside-work-tree' => [0, 'true'],
        'rev-parse HEAD' => [0, 'abc123def456'],
        'status --porcelain' => [0, ''],
    ];

    $GLOBALS['updates_test_ran'] = [];

    Process::fake(function (PendingProcess $process) use ($results, $defaults) {
        $line = is_array($process->command) ? implode(' ', $process->command) : $process->command;
        $GLOBALS['updates_test_ran'][] = $line;

        foreach ([...$defaults, ...$results] as $needle => $result) {
            if (str_contains($line, $needle)) {
                return Process::result($result[1] ?? '', exitCode: $result[0]);
            }
        }

        return Process::result('');
    });
}

/**
 * @return list<string>
 */
function ranCommands(): array
{
    return $GLOBALS['updates_test_ran'] ?? [];
}

test('super admins see the updates tab in site settings', function () {
    fakeCommands();

    $this->actingAs($this->admin)->get(SiteSettings::getUrl())
        ->assertOk()
        ->assertSee('Checking for updates');

    // The panel loads after the page, so GitHub never holds Site Settings up.
    Livewire::test(UpdatesPanel::class)
        ->assertSee('Pre-flight checks')
        ->assertSee('v2.0.0')
        ->assertSee('Update available');
});

test('site settings still opens when github cannot be reached', function () {
    fakeCommands();
    Http::fake(['api.github.com/*' => fn () => throw new ConnectionException('Connection timed out')]);
    $this->actingAs($this->admin);

    $this->get(SiteSettings::getUrl())->assertOk();

    expect(app(UpdateManager::class)->latestRelease(fresh: true))->toBeNull();
    Livewire::test(UpdatesPanel::class)->assertOk()->assertSee('Pre-flight checks');
});

test('other administrators get no updates tab and cannot load the panel', function () {
    $administrator = cmsUser('administrator');
    $this->actingAs($administrator);

    if (SiteSettings::canAccess()) {
        $this->get(SiteSettings::getUrl())->assertOk()->assertDontSee('Pre-flight checks');
    }

    Livewire::test(UpdatesPanel::class)->assertForbidden();
});

test('the old updates address is gone', function () {
    $this->actingAs($this->admin)->get('/admin/updates')->assertNotFound();
});

test('release notes are shown without raw html', function () {
    fakeCommands();
    $this->actingAs($this->admin);

    $notes = (string) Livewire::test(UpdatesPanel::class)->instance()->releaseNotes();

    expect($notes)->toContain('<li>Faster pages</li>')->not->toContain('<script>');
});

test('the release is not found when github does not answer', function () {
    Setting::query()->where('key', 'updates.repository')->sole()->update(['value' => 'acme/missing']);
    Http::fake(['api.github.com/repos/acme/missing/*' => Http::response([], 404)]);
    fakeCommands();

    expect(app(UpdateManager::class)->latestRelease(fresh: true))->toBeNull();
});

test('starting an update records it and launches the updater in the background', function () {
    fakeCommands();

    $update = app(UpdateManager::class)->start($this->admin, 'v2.0.0');

    expect($update->status)->toBe(SystemUpdate::PENDING)
        ->and($update->from_commit)->toBe('abc123def456')
        ->and($update->to_version)->toBe('v2.0.0');

    expect(collect(ranCommands())->contains(fn ($line) => str_contains($line, 'nohup') && str_contains($line, 'cms:update --run='.$update->id)))->toBeTrue();
});

test('updates need a super admin, the latest release and passing checks', function () {
    fakeCommands();
    $updates = app(UpdateManager::class);

    expect(fn () => $updates->start(cmsUser('administrator'), 'v2.0.0'))->toThrow(AuthorizationException::class)
        ->and(fn () => $updates->start($this->admin, 'v9.9.9'))->toThrow(ValidationException::class);

    fakeCommands(['status --porcelain' => [0, ' M app/Models/User.php']]);
    expect(fn () => $updates->start($this->admin, 'v2.0.0'))->toThrow(ValidationException::class, 'No local code changes');

    fakeCommands(['describe --tags --abbrev=0' => [0, 'v2.0.0']]);
    expect(fn () => $updates->start($this->admin, 'v2.0.0'))->toThrow(ValidationException::class, 'already installed');

    expect(SystemUpdate::query()->count())->toBe(0);
});

test('a successful update checks out the release, migrates and leaves maintenance mode as it was', function () {
    fakeCommands();
    $update = SystemUpdate::query()->create(['from_version' => 'v1.4.0', 'from_commit' => 'abc123', 'to_version' => 'v2.0.0', 'status' => SystemUpdate::PENDING]);

    expect(app(UpdateManager::class)->run($update))->toBeTrue();

    $update->refresh();
    $ran = ranCommands();

    expect($update->status)->toBe(SystemUpdate::SUCCEEDED)
        ->and($update->finished_at)->not->toBeNull()
        ->and($update->log)->toContain('Updating the database')
        ->and(collect($ran)->contains(fn ($l) => str_contains($l, 'checkout --quiet tags/v2.0.0')))->toBeTrue()
        ->and(collect($ran)->contains(fn ($l) => str_contains($l, 'install --no-interaction')))->toBeTrue()
        ->and(collect($ran)->contains(fn ($l) => str_contains($l, 'migrate --force')))->toBeTrue()
        ->and(Setting::getBooleanValue('features.maintenance_mode'))->toBeFalse();
});

test('a failure before migrating puts the previous code back', function () {
    fakeCommands(['install --no-interaction' => [1, 'Your requirements could not be resolved']]);
    $update = SystemUpdate::query()->create(['from_version' => 'v1.4.0', 'from_commit' => 'abc123', 'to_version' => 'v2.0.0', 'status' => SystemUpdate::PENDING]);

    expect(app(UpdateManager::class)->run($update))->toBeFalse();

    $update->refresh();

    expect($update->status)->toBe(SystemUpdate::FAILED)
        ->and($update->log)->toContain('Your requirements could not be resolved')
        ->and($update->log)->toContain('Going back to the previous code')
        ->and(collect(ranCommands())->contains(fn ($l) => str_contains($l, 'checkout --quiet abc123')))->toBeTrue()
        ->and(collect(ranCommands())->contains(fn ($l) => str_contains($l, 'migrate')))->toBeFalse()
        ->and(Setting::getBooleanValue('features.maintenance_mode'))->toBeFalse();
});

test('a failure after migrating keeps the new code', function () {
    fakeCommands(['optimize:clear' => [1, 'boom']]);
    $update = SystemUpdate::query()->create(['from_version' => 'v1.4.0', 'from_commit' => 'abc123', 'to_version' => 'v2.0.0', 'status' => SystemUpdate::PENDING]);

    app(UpdateManager::class)->run($update);

    expect($update->refresh()->status)->toBe(SystemUpdate::FAILED)
        ->and($update->log)->toContain('The database was already updated')
        ->and(collect(ranCommands())->contains(fn ($l) => str_contains($l, 'checkout --quiet abc123')))->toBeFalse();
});

test('an update started from the page needs the version typed', function () {
    fakeCommands();
    $this->actingAs($this->admin);

    Livewire::test(UpdatesPanel::class)
        ->callAction('update', ['confirm' => 'v1.0.0'])
        ->assertHasActionErrors(['confirm']);

    Livewire::test(UpdatesPanel::class)->callAction('update', ['confirm' => 'v2.0.0'])->assertHasNoActionErrors();

    expect(SystemUpdate::query()->sole()->to_version)->toBe('v2.0.0');
});

test('the command line can check for a release', function () {
    fakeCommands();

    $this->artisan('cms:update --check')->expectsOutputToContain('v2.0.0')->assertSuccessful();
});

test('official releases are used unless a fork is set', function () {
    Setting::query()->where('key', 'updates.repository')->sole()->update(['value' => '']);

    expect(app(UpdateManager::class)->repository())->toBe('chikaima-projects/Press');
});

test('the release is fetched from the update repository, with the token kept out of the command', function () {
    setSetting('updates.token', 'ghp_secret123');
    fakeCommands();
    $env = [];
    Process::fake(function (PendingProcess $process) use (&$env) {
        $line = implode(' ', (array) $process->command);
        $GLOBALS['updates_test_ran'][] = $line;

        if (str_contains($line, ' fetch ')) {
            $env = $process->environment;
        }

        return Process::result(str_contains($line, 'describe') ? 'v1.4.0' : '');
    });

    $update = SystemUpdate::query()->create(['from_version' => 'v1.4.0', 'from_commit' => 'abc123', 'to_version' => 'v2.0.0', 'status' => SystemUpdate::PENDING]);
    app(UpdateManager::class)->run($update);

    $fetch = collect(ranCommands())->first(fn (string $line) => str_contains($line, ' fetch '));

    expect($fetch)->toContain('https://github.com/acme/press-by-c.git +refs/tags/v2.0.0:refs/tags/v2.0.0')
        ->and($fetch)->not->toContain('origin')
        ->and($fetch)->not->toContain('ghp_secret123')
        ->and($env['GIT_CONFIG_VALUE_0'] ?? '')->toBe('Authorization: Basic '.base64_encode('x-access-token:ghp_secret123'))
        ->and($update->refresh()->log)->not->toContain('ghp_secret123');
});

test('the update button only shows when a newer release is out', function () {
    fakeCommands();
    $this->actingAs($this->admin);

    Livewire::test(UpdatesPanel::class)->assertActionVisible('update');

    fakeCommands(['describe --tags --abbrev=0' => [0, 'v2.0.0']]);
    Livewire::test(UpdatesPanel::class)->assertActionHidden('update')->assertDontSee('Update to');
});

test('a waiting update is remembered for the menu badge without calling github again', function () {
    fakeCommands();
    $updates = app(UpdateManager::class);

    expect($updates->updateWaiting())->toBeFalse()
        ->and($updates->refreshWaiting())->toBeTrue()
        ->and($updates->updateWaiting())->toBeTrue();

    expect(SiteSettings::getNavigationBadge())->toBeNull();

    $this->actingAs($this->admin);
    expect(SiteSettings::getNavigationBadge())->toBe('Update')
        ->and(SiteSettings::getNavigationBadgeColor())->toBe('danger');

    $this->actingAs(cmsUser('administrator'));
    expect(SiteSettings::getNavigationBadge())->toBeNull();
});

test('the updates tab is flagged and the status card glows when an update is waiting', function () {
    fakeCommands();
    $this->actingAs($this->admin);

    // Loading the panel (or the hourly check) records what it found.
    Livewire::test(UpdatesPanel::class)->assertSeeHtml('data-glow');

    $this->get(SiteSettings::getUrl())->assertOk()->assertSee('New');

    fakeCommands(['describe --tags --abbrev=0' => [0, 'v2.0.0']]);
    Livewire::test(UpdatesPanel::class)->assertDontSeeHtml('data-glow');

    expect(app(UpdateManager::class)->updateWaiting())->toBeFalse();
});

test('the hourly check keeps the waiting flag current', function () {
    fakeCommands();

    $this->artisan('cms:update --check')->assertSuccessful();

    expect(app(UpdateManager::class)->updateWaiting())->toBeTrue();
});

test('a blocked update names the changed files', function () {
    fakeCommands(['status --porcelain' => [0, " M app/Models/User.php\n M routes/web.php\n M composer.json"]]);

    $check = collect(app(UpdateManager::class)->preflight())->firstWhere('label', 'No local code changes');

    expect($check['ok'])->toBeFalse()
        ->and($check['detail'])->toBe('3 changed files (app/Models/User.php, routes/web.php, +1). Commit or undo them first.');
});

test('files added to the code outside any release block an update', function () {
    fakeCommands(['ls-files --others' => [0, "public/shell.php\napp/Backdoor.php\nroutes/extra.php"]]);

    $check = collect(app(UpdateManager::class)->preflight())->firstWhere('label', 'No unknown files');

    expect($check['ok'])->toBeFalse()
        ->and($check['detail'])->toStartWith('3 files not in any release (public/shell.php, app/Backdoor.php, +1).')
        ->and(fn () => app(UpdateManager::class)->start($this->admin, 'v2.0.0'))->toThrow(ValidationException::class, 'No unknown files');
});
