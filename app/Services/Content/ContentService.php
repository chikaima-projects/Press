<?php

namespace App\Services\Content;

use App\Models\ContentVersion;
use App\Models\Contracts\VersionedContent;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\Exceptions\ContentConflictException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Shared plumbing for the content services: permission checks, optimistic
 * locking and version creation.
 */
abstract class ContentService
{
    public function __construct(
        protected readonly ContentValidator $validator,
        protected readonly ContentMediaReferences $mediaReferences,
        protected readonly AuditLogger $audit,
    ) {}

    protected function authorize(User $actor, string $ability, mixed $subject): void
    {
        Gate::forUser($actor)->authorize($ability, $subject);
    }

    /**
     * Atomically take ownership of the next change to $content. The update
     * only succeeds while lock_version still has the value the caller saw,
     * so concurrent edits fail loudly instead of overwriting each other.
     * Must be called inside a transaction.
     *
     * @throws ContentConflictException
     */
    protected function claim(VersionedContent&Model $content, ?int $expectedLockVersion): void
    {
        $expected = $expectedLockVersion ?? $content->lock_version;

        $updated = $content->newQuery()
            ->whereKey($content->getKey())
            ->where('lock_version', $expected)
            ->update(['lock_version' => $expected + 1, 'updated_at' => now()]);

        if ($updated !== 1) {
            throw ContentConflictException::forStaleVersion();
        }

        $content->forceFill(['lock_version' => $expected + 1])->syncOriginalAttribute('lock_version');
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    protected function createVersion(
        VersionedContent&Model $content,
        array $snapshot,
        ?User $actor,
        ?string $changeDescription = null,
        ?ContentVersion $restoredFrom = null,
    ): ContentVersion {
        $number = (int) ContentVersion::query()
            ->where('versionable_type', $content->getMorphClass())
            ->where('versionable_id', $content->getKey())
            ->max('version_number') + 1;

        $version = ContentVersion::create([
            'versionable_type' => $content->getMorphClass(),
            'versionable_id' => $content->getKey(),
            'version_number' => $number,
            'schema_version' => ContentVersion::SCHEMA_VERSION,
            'content' => $snapshot,
            'change_description' => $changeDescription,
            'restored_from_id' => $restoredFrom?->getKey(),
            'created_by' => $actor?->getKey(),
        ]);

        $this->mediaReferences->record($version);

        return $version;
    }

    /**
     * @return array<string, mixed>
     */
    protected function describe(VersionedContent&Model $content, ?ContentVersion $version = null): array
    {
        return array_filter([
            'title' => $version?->get('title'),
            'slug' => $version?->get('slug'),
            'version' => $version?->version_number,
        ], fn ($value) => $value !== null);
    }
}
