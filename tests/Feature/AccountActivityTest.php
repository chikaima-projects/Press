<?php

use App\Models\AccountEvent;
use App\Models\Setting;
use App\Models\User;
use App\Support\UserAgent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;
use STS\FilamentImpersonate\ImpersonateManager;

uses(RefreshDatabase::class);

const CHROME_ON_MAC = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

function eventTypes(User $user): array
{
    return AccountEvent::query()->where('user_id', $user->id)->orderBy('id')->pluck('type')->all();
}

test('signing in, and failing to, are recorded with the device', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $this->withHeader('User-Agent', CHROME_ON_MAC)->post('/login', ['login' => $user->email, 'password' => 'wrong-password']);
    $this->withHeader('User-Agent', CHROME_ON_MAC)->post('/login', ['login' => $user->email, 'password' => 'password']);

    expect(eventTypes($user))->toBe([AccountEvent::SIGN_IN_FAILED, AccountEvent::SIGNED_IN]);

    $event = AccountEvent::query()->where('type', AccountEvent::SIGNED_IN)->sole();
    expect(UserAgent::describe($event->user_agent))->toBe('Chrome on macOS')
        ->and($event->ip_address)->toBe('127.0.0.1');
});

test('password and profile changes are recorded', function () {
    $user = User::factory()->create(['password' => Hash::make('password')]);

    $this->actingAs($user)->put(route('settings.password.update'), [
        'current_password' => 'password',
        'password' => 'new-Password-123!',
        'password_confirmation' => 'new-Password-123!',
    ])->assertSessionHasNoErrors();

    // Saving without changes is not an event.
    $this->actingAs($user)->patch(route('settings.profile.update'), ['name' => $user->name, 'email' => $user->email]);
    $this->actingAs($user)->patch(route('settings.profile.update'), ['name' => 'New Name', 'email' => 'new@example.com']);

    expect(eventTypes($user))->toBe([AccountEvent::PASSWORD_CHANGED, AccountEvent::PROFILE_UPDATED])
        ->and(AccountEvent::query()->where('type', AccountEvent::PROFILE_UPDATED)->value('properties'))
        ->toBe(['changed' => ['name', 'email']]);
});

test('confirming two-factor authentication is recorded', function () {
    Setting::updateOrCreate(['key' => 'features.enable_two_factor_auth'], ['value' => true, 'type' => 'boolean', 'group' => 'features']);
    $provider = new Google2FA;
    $secret = $provider->generateSecretKey();
    $user = User::factory()->create(['two_factor_secret' => encrypt($secret)]);

    $this->actingAs($user)
        ->put(route('settings.security.update'), ['code' => $provider->getCurrentOtp($secret)])
        ->assertSessionHasNoErrors();

    expect(eventTypes($user))->toBe([AccountEvent::TWO_FACTOR_ON]);
});

test('nothing is recorded while staff impersonate a member', function () {
    $member = User::factory()->create();
    app(ImpersonateManager::class)->enter(cmsUser('admin'), $member);

    $this->actingAs($member)->patch(route('settings.profile.update'), ['name' => 'Changed by staff', 'email' => $member->email]);

    expect(eventTypes($member))->toBe([]);
});

test('the dashboard summarises the account and lists recent activity', function () {
    $user = User::factory()->create();
    AccountEvent::query()->create(['user_id' => $user->id, 'type' => AccountEvent::SIGNED_IN, 'user_agent' => CHROME_ON_MAC]);
    AccountEvent::query()->create(['user_id' => $user->id, 'type' => AccountEvent::SIGN_IN_FAILED]);
    AccountEvent::query()->create(['user_id' => $user->id, 'type' => AccountEvent::PASSWORD_CHANGED]);
    AccountEvent::query()->create(['user_id' => User::factory()->create()->id, 'type' => AccountEvent::SIGNED_IN]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('stats.sign_ins', 1)
            ->where('stats.failed_sign_ins', 1)
            ->where('stats.email_verified', true)
            ->has('activity', 3)
            ->where('activity.0.title', 'Password changed')
            ->where('activity.2.detail', 'Chrome on macOS')
            ->has('devices'));
});

test('old account events are pruned', function () {
    $user = User::factory()->create();
    $old = AccountEvent::query()->create(['user_id' => $user->id, 'type' => AccountEvent::SIGNED_IN]);
    $old->forceFill(['created_at' => now()->subDays(AccountEvent::KEEP_DAYS + 1)])->save();
    AccountEvent::query()->create(['user_id' => $user->id, 'type' => AccountEvent::SIGNED_IN]);

    $this->artisan('model:prune', ['--model' => [AccountEvent::class]])->assertSuccessful();

    expect(AccountEvent::query()->count())->toBe(1);
});

test('devices are described in plain words', function (?string $agent, string $name) {
    expect(UserAgent::describe($agent))->toBe($name);
})->with([
    [CHROME_ON_MAC, 'Chrome on macOS'],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1', 'Safari on iPhone'],
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0', 'Edge on Windows'],
    ['Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0', 'Firefox on Linux'],
    [null, 'Unknown device'],
]);
