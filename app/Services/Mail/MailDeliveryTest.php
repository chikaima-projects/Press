<?php

namespace App\Services\Mail;

use App\Models\Setting;
use App\Models\User;
use App\Notifications\MailDeliveryTestCode;
use App\Support\Features;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/**
 * Proves that email really arrives: an administrator is sent a code and
 * types it back. The pass is tied to the mail settings in use at the time
 * (mailer, From address and credentials), so changing any of them later
 * means testing again. Features that would lock people out when email is
 * broken, such as email verification, wait for a pass.
 */
class MailDeliveryTest
{
    public const MINUTES = 15;

    /** Fingerprint of the mail settings that passed the last test. */
    public const PASSED_SETTING = 'mail_test.passed_fingerprint';

    /**
     * Whether email can be sent and the current mail settings passed a test.
     */
    public function passed(): bool
    {
        if (! Features::mailConfigured()) {
            return false;
        }

        $stored = Setting::getValue(self::PASSED_SETTING);

        return is_string($stored) && $stored !== '' && hash_equals($stored, $this->fingerprint());
    }

    /**
     * Whether some earlier test passed but the mail settings have changed since.
     */
    public function outdated(): bool
    {
        return filled(Setting::getValue(self::PASSED_SETTING)) && ! $this->passed();
    }

    /**
     * Email a fresh code to the user, straight away (not queued) so a
     * failure shows up here. Throws when the mail provider refuses it.
     */
    public function send(User $user): void
    {
        $code = (string) random_int(100000, 999999);

        Notification::sendNow($user, new MailDeliveryTestCode($code));

        Cache::put($this->cacheKey($user), [
            'code' => hash('sha256', $code),
            'fingerprint' => $this->fingerprint(),
        ], now()->addMinutes(self::MINUTES));
    }

    /**
     * Whether a code was sent to the user and is still waiting to be entered.
     */
    public function pending(User $user): bool
    {
        return Cache::has($this->cacheKey($user));
    }

    /**
     * Check the code the user typed. A correct code for the current mail
     * settings records the pass.
     */
    public function confirm(User $user, string $code): bool
    {
        $pending = Cache::get($this->cacheKey($user));

        if (! is_array($pending)
            || ! hash_equals($pending['code'], hash('sha256', trim($code)))
            || ! hash_equals($pending['fingerprint'], $this->fingerprint())) {
            return false;
        }

        Cache::forget($this->cacheKey($user));
        $this->recordPass();

        return true;
    }

    /**
     * Mark the current mail settings as tested.
     */
    public function recordPass(): void
    {
        Setting::updateOrCreate(
            ['key' => self::PASSED_SETTING],
            ['value' => $this->fingerprint(), 'type' => 'string', 'group' => 'mail_test'],
        );
    }

    /**
     * A keyed hash of the mail settings in effect (from Site Settings or
     * .env). It never holds the credentials themselves.
     */
    public function fingerprint(): string
    {
        $mailer = (string) config('mail.default');
        $service = $mailer === 'cloudflare' ? 'cloudflare_email' : $mailer;

        return hash_hmac('sha256', (string) json_encode([
            $mailer,
            config('mail.from.address'),
            config("mail.mailers.{$mailer}"),
            config("services.{$service}"),
        ]), (string) config('app.key'));
    }

    private function cacheKey(User $user): string
    {
        return 'mail-test:'.$user->getKey();
    }
}
