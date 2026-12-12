<?php

use App\Filament\Pages\SiteSettings;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\MailDeliveryTestCode;
use App\Services\Mail\MailDeliveryTest;
use App\Support\Features;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

function turnOnEmailVerification(): void
{
    Setting::updateOrCreate(
        ['key' => Features::EMAIL_VERIFICATION],
        ['value' => 'true', 'type' => 'boolean', 'group' => 'features'],
    );
}

/** The email settings a fresh install starts with. */
function seedEmailSettings(): void
{
    foreach (config('site-defaults.emailSettings') as $key => $setting) {
        Setting::updateOrCreate(['key' => $key], [...$setting, 'group' => 'email']);
    }
}

test('email verification is off by default', function () {
    $user = User::factory()->unverified()->create();

    expect(Features::emailVerification())->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeTrue();
});

test('turning email verification on has no effect until a test email has passed', function () {
    turnOnEmailVerification();
    $user = User::factory()->unverified()->create();

    expect(Features::emailVerification())->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeTrue();

    $this->markMailDeliveryTested();

    expect(Features::emailVerification())->toBeTrue()
        ->and($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('changing the mail settings after a test pauses email verification', function () {
    turnOnEmailVerification();
    $this->markMailDeliveryTested();

    config(['mail.from.address' => 'someone-else@example.com']);

    expect(Features::emailVerification())->toBeFalse()
        ->and(app(MailDeliveryTest::class)->outdated())->toBeTrue();
});

test('email verification stays off in production while only the log mailer is set up', function () {
    turnOnEmailVerification();
    $this->markMailDeliveryTested();

    config(['mail.default' => 'log']);
    app()->detectEnvironment(fn () => 'production');

    expect(Features::emailVerification())->toBeFalse();
});

test('a test email code proves delivery and unlocks email verification', function () {
    Notification::fake();
    $admin = cmsUser('admin');
    $test = app(MailDeliveryTest::class);

    $test->send($admin);

    $code = null;
    Notification::assertSentTo($admin, MailDeliveryTestCode::class, function (MailDeliveryTestCode $n) use (&$code) {
        $code = $n->code;

        return true;
    });

    expect($test->pending($admin))->toBeTrue()
        ->and($test->confirm($admin, '000000'))->toBeFalse()
        ->and($test->passed())->toBeFalse()
        ->and($test->confirm($admin, $code))->toBeTrue()
        ->and($test->passed())->toBeTrue()
        ->and($test->pending($admin))->toBeFalse();
});

test('a test email code does not count once the mail settings change', function () {
    Notification::fake();
    $admin = cmsUser('admin');
    $test = app(MailDeliveryTest::class);

    $test->send($admin);
    $code = null;
    Notification::assertSentTo($admin, MailDeliveryTestCode::class, function (MailDeliveryTestCode $n) use (&$code) {
        $code = $n->code;

        return true;
    });

    config(['mail.from.address' => 'changed@example.com']);

    expect($test->confirm($admin, $code))->toBeFalse()
        ->and($test->passed())->toBeFalse();
});

test('the settings page locks the toggle until the test passes and runs the test end to end', function () {
    Notification::fake();
    seedEmailSettings();
    $admin = cmsUser('admin');
    $this->actingAs($admin);

    Livewire::test(SiteSettings::class)
        ->assertFormFieldIsDisabled('data.'.Features::EMAIL_VERIFICATION)
        ->call('sendTestEmail');

    $code = null;
    Notification::assertSentTo($admin, MailDeliveryTestCode::class, function (MailDeliveryTestCode $n) use (&$code) {
        $code = $n->code;

        return true;
    });

    Livewire::test(SiteSettings::class)
        ->call('confirmTestEmail', $code)
        ->assertFormFieldIsEnabled('data.'.Features::EMAIL_VERIFICATION);

    expect(app(MailDeliveryTest::class)->passed())->toBeTrue();
});

test('the settings page refuses to test unsaved email settings', function () {
    Notification::fake();
    seedEmailSettings();
    $this->actingAs(cmsUser('admin'));

    Livewire::test(SiteSettings::class)
        ->set('data.email.from.address', 'unsaved@example.com')
        ->call('sendTestEmail');

    Notification::assertNothingSent();
});
