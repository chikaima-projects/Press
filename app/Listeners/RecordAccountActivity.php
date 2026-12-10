<?php

namespace App\Listeners;

use App\Models\AccountEvent;
use App\Models\User;
use App\Services\Account\AccountActivity;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

/**
 * Turns sign-in and security events into the member's activity list.
 * Discovered by Laravel: each handle* method listens for the event it takes.
 */
class RecordAccountActivity
{
    public function __construct(private readonly AccountActivity $activity) {}

    public function handleLogin(Login $event): void
    {
        $this->record($event->user, AccountEvent::SIGNED_IN);
    }

    public function handleFailed(Failed $event): void
    {
        // Fortify does not say which account was tried: find it from what was typed (email or phone).
        $login = collect($event->credentials)->except('password')->first();
        $user = $event->user ?? (is_string($login) && $login !== ''
            ? User::query()->where('email', $login)->orWhere('phone', $login)->first()
            : null);

        $this->record($user, AccountEvent::SIGN_IN_FAILED);
    }

    public function handlePasswordReset(PasswordReset $event): void
    {
        $this->record($event->user, AccountEvent::PASSWORD_RESET);
    }

    public function handleVerified(Verified $event): void
    {
        $this->record($event->user, AccountEvent::EMAIL_VERIFIED);
    }

    public function handleTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $this->record($event->user, AccountEvent::TWO_FACTOR_ON);
    }

    public function handleTwoFactorDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        $this->record($event->user, AccountEvent::TWO_FACTOR_OFF);
    }

    public function handleRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        $this->record($event->user, AccountEvent::RECOVERY_CODES_NEW);
    }

    public function handleRecoveryCodeReplaced(RecoveryCodeReplaced $event): void
    {
        $this->record($event->user, AccountEvent::RECOVERY_CODE_USED);
    }

    private function record(mixed $user, string $type): void
    {
        if ($user instanceof User) {
            $this->activity->record($user, $type);
        }
    }
}
