<?php

namespace App\Services\Content;

use App\Models\AuditEvent;
use App\Models\ContentVersion;
use App\Models\PreviewToken;
use App\Models\VersionedModel;

/**
 * Deletes old revisions beyond the configured retention. Never deletes:
 * the active draft, published or scheduled version; versions behind an
 * active preview link; or versions recorded as published or scheduled in
 * the audit log.
 */
class RevisionPruner
{
    private const PUBLICATION_ACTIONS = [
        'content.published',
        'content.published_on_schedule',
        'content.scheduled',
    ];

    public function prune(?int $keep = null): int
    {
        $keep = max(1, $keep ?? (int) config('cms.revisions.keep', 50));
        $deleted = 0;

        foreach (ContentPublisher::CONTENT_TYPES as $class) {
            $class::query()->withTrashed()->select(['id', 'draft_version_id', 'published_version_id', 'scheduled_version_id'])
                ->chunkById(200, function ($items) use ($keep, &$deleted) {
                    foreach ($items as $content) {
                        $deleted += $this->pruneItem($content, $keep);
                    }
                });
        }

        return $deleted;
    }

    private function pruneItem(VersionedModel $content, int $keep): int
    {
        $versionIds = ContentVersion::query()
            ->where('versionable_type', $content->getMorphClass())
            ->where('versionable_id', $content->getKey())
            ->orderByDesc('version_number')
            ->pluck('id');

        $candidates = $versionIds->slice($keep);

        if ($candidates->isEmpty()) {
            return 0;
        }

        $protected = collect([
            $content->draft_version_id,
            $content->published_version_id,
            $content->scheduled_version_id,
        ])
            ->merge(PreviewToken::query()->active()->whereIn('content_version_id', $candidates)->pluck('content_version_id'))
            ->merge(AuditEvent::query()
                ->whereIn('action', self::PUBLICATION_ACTIONS)
                ->whereIn('content_version_id', $candidates)
                ->pluck('content_version_id'))
            ->filter()
            ->all();

        $prunable = $candidates->diff($protected)->values();

        if ($prunable->isEmpty()) {
            return 0;
        }

        // Clear self-references first so restored-from links never block deletion.
        ContentVersion::query()->whereIn('restored_from_id', $prunable)->toBase()->update(['restored_from_id' => null]);

        return ContentVersion::query()->whereIn('id', $prunable)->delete();
    }
}
