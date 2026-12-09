<?php

namespace App\Services\Content;

use App\Models\ContentVersion;
use App\Models\Contracts\VersionedContent;
use App\Models\PreviewToken;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Shareable preview links. Each link grants read access to exactly one
 * content version, expires, and can be revoked. Only a hash is stored, so
 * a database leak does not expose working links.
 */
class PreviewTokenService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{token: string, preview: PreviewToken}
     */
    public function create(User $actor, VersionedContent&Model $content, ?ContentVersion $version = null, ?int $ttlHours = null): array
    {
        Gate::forUser($actor)->authorize('update', $content);

        $version ??= $content->draftVersion;

        if (! $version || $version->versionable_type !== $content->getMorphClass() || $version->versionable_id !== $content->getKey()) {
            throw new InvalidArgumentException('The version does not belong to this content.');
        }

        $ttl = min(
            max(1, $ttlHours ?? (int) config('cms.preview.default_ttl_hours', 24)),
            (int) config('cms.preview.max_ttl_hours', 336),
        );

        $token = Str::random(48);

        $preview = PreviewToken::create([
            'content_version_id' => $version->getKey(),
            'token_hash' => $this->hash($token),
            'created_by' => $actor->getKey(),
            'expires_at' => now()->addHours($ttl),
        ]);

        $this->audit->record('preview.created', $actor, $content, ['expires_at' => $preview->expires_at->toIso8601String()], $version);

        return ['token' => $token, 'preview' => $preview];
    }

    /**
     * The version a token grants access to, or null if it is unknown,
     * expired or revoked.
     */
    public function resolve(string $token): ?ContentVersion
    {
        $preview = PreviewToken::query()->active()->where('token_hash', $this->hash($token))->first();

        if (! $preview) {
            return null;
        }

        $preview->forceFill(['last_used_at' => now()])->save();

        return $preview->contentVersion;
    }

    public function revoke(User $actor, PreviewToken $preview): void
    {
        $content = $preview->contentVersion->versionable;

        Gate::forUser($actor)->authorize('update', $content);

        $preview->forceFill(['revoked_at' => now()])->save();

        $this->audit->record('preview.revoked', $actor, $content, [], $preview->contentVersion);
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
