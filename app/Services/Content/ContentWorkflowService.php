<?php

namespace App\Services\Content;

use App\Enums\DraftStatus;
use App\Models\Contracts\VersionedContent;
use App\Models\User;
use App\Services\Content\Exceptions\InvalidWorkflowTransition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Review workflow for the current draft: Draft -> In review -> Approved.
 * The review state never affects the live version.
 */
class ContentWorkflowService extends ContentService
{
    public function submitForReview(User $actor, VersionedContent&Model $content, ?int $expectedLockVersion = null): void
    {
        $this->authorize($actor, 'update', $content);
        $this->assertStatus($content, [DraftStatus::Draft], 'Only drafts can be submitted for review.');

        if (! $content->hasUnpublishedChanges()) {
            throw new InvalidWorkflowTransition('There are no unpublished changes to review.');
        }

        $this->transition($actor, $content, DraftStatus::InReview, 'content.submitted_for_review', $expectedLockVersion);
    }

    public function approve(User $actor, VersionedContent&Model $content, ?int $expectedLockVersion = null): void
    {
        $this->authorize($actor, 'review', $content);
        $this->assertStatus($content, [DraftStatus::InReview], 'Only content in review can be approved.');

        $this->transition($actor, $content, DraftStatus::Approved, 'content.approved', $expectedLockVersion);
    }

    public function returnToDraft(
        User $actor,
        VersionedContent&Model $content,
        ?string $note = null,
        ?int $expectedLockVersion = null,
    ): void {
        $this->authorize($actor, 'review', $content);
        $this->assertStatus($content, [DraftStatus::InReview, DraftStatus::Approved], 'Only content in review or approved can be returned to draft.');

        $this->transition($actor, $content, DraftStatus::Draft, 'content.returned_to_draft', $expectedLockVersion, array_filter(['note' => $note]));
    }

    /**
     * @param  list<DraftStatus>  $allowed
     */
    private function assertStatus(VersionedContent&Model $content, array $allowed, string $message): void
    {
        if (! in_array($content->draft_status, $allowed, true)) {
            throw new InvalidWorkflowTransition($message);
        }
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function transition(
        User $actor,
        VersionedContent&Model $content,
        DraftStatus $status,
        string $action,
        ?int $expectedLockVersion,
        array $properties = [],
    ): void {
        DB::transaction(function () use ($actor, $content, $status, $action, $expectedLockVersion, $properties) {
            $this->claim($content, $expectedLockVersion);

            $content->forceFill(['draft_status' => $status])->save();

            $this->audit->record($action, $actor, $content, $properties, $content->draftVersion);
        });
    }
}
