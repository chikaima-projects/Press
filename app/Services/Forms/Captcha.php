<?php

namespace App\Services\Forms;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Optional Cloudflare Turnstile check for forms. Turned on by entering both
 * keys in Site Settings › Website › Spam protection.
 */
class Captcha
{
    public const SITE_KEY = 'captcha.turnstile.site_key';

    public const SECRET_KEY = 'captcha.turnstile.secret_key';

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function enabled(): bool
    {
        return filled($this->siteKey()) && filled(Setting::getValue(self::SECRET_KEY));
    }

    public function siteKey(): ?string
    {
        $key = Setting::getValue(self::SITE_KEY);

        return is_string($key) && $key !== '' ? $key : null;
    }

    /**
     * True when Cloudflare accepts the token. A network failure counts as a
     * failed check, so a form never lets unverified submissions through.
     */
    public function verify(?string $token): bool
    {
        if (blank($token) || strlen((string) $token) > 2048) {
            return false;
        }

        try {
            return (bool) Http::asForm()->timeout(5)->post(self::VERIFY_URL, [
                'secret' => (string) Setting::getValue(self::SECRET_KEY),
                'response' => $token,
            ])->json('success', false);
        } catch (Throwable $e) {
            Log::warning('Form CAPTCHA check could not reach Cloudflare.', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
