<?php

namespace App\Services\Website;

use App\Enums\ContentVisibility;
use App\Models\ContentVersion;
use App\Models\VersionedModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Enforces page and post visibility on the server.
 *
 * Password access is remembered in the visitor's session for a limited
 * time and is tied to the current password, so changing the password
 * signs everyone out of that page.
 */
class ContentAccess
{
    public const ALLOWED = 'allowed';

    public const PASSWORD_REQUIRED = 'password_required';

    public const FORBIDDEN = 'forbidden';

    private const SESSION_KEY = 'content_access';

    /**
     * @return self::ALLOWED|self::PASSWORD_REQUIRED|self::FORBIDDEN
     */
    public function decide(Request $request, VersionedModel $content, ContentVersion $version): string
    {
        return match ($this->visibility($version)) {
            ContentVisibility::Public, ContentVisibility::Unlisted => self::ALLOWED,
            ContentVisibility::Password => $this->hasPasswordAccess($request, $content, $version) ? self::ALLOWED : self::PASSWORD_REQUIRED,
            ContentVisibility::Private => $request->user()?->can('view', $content) ? self::ALLOWED : self::FORBIDDEN,
        };
    }

    public function visibility(ContentVersion $version): ContentVisibility
    {
        return ContentVisibility::tryFrom((string) $version->get('visibility')) ?? ContentVisibility::Private;
    }

    /**
     * Whether the response must stay out of shared caches and search
     * engines because it is not plain public content.
     */
    public function isRestricted(ContentVersion $version): bool
    {
        return in_array($this->visibility($version), [ContentVisibility::Password, ContentVisibility::Private], true);
    }

    public function attempt(Request $request, VersionedModel $content, ContentVersion $version, string $password): bool
    {
        $hash = $version->get('password_hash');

        if ($this->visibility($version) !== ContentVisibility::Password || ! is_string($hash) || ! Hash::check($password, $hash)) {
            return false;
        }

        $request->session()->put($this->key($content), [
            'fingerprint' => $this->fingerprint($hash),
            'expires_at' => now()->addMinutes($this->ttlMinutes())->getTimestamp(),
        ]);

        return true;
    }

    private function hasPasswordAccess(Request $request, VersionedModel $content, ContentVersion $version): bool
    {
        $hash = $version->get('password_hash');

        if (! is_string($hash) || $hash === '' || ! $request->hasSession()) {
            return false;
        }

        $grant = $request->session()->get($this->key($content));

        if (! is_array($grant) || ($grant['expires_at'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget($this->key($content));

            return false;
        }

        return hash_equals($this->fingerprint($hash), (string) ($grant['fingerprint'] ?? ''));
    }

    private function key(VersionedModel $content): string
    {
        return self::SESSION_KEY.'.'.$content::contentType().'_'.$content->getKey();
    }

    private function fingerprint(string $hash): string
    {
        return hash_hmac('sha256', $hash, (string) config('app.key'));
    }

    private function ttlMinutes(): int
    {
        return max(1, (int) config('cms.password_access_minutes', 120));
    }
}
