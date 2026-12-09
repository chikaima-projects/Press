<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * Page permissions. Authors have none: pages are managed by editors and
 * administrators. Super administrators pass every check (Gate::before).
 */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely('view_any_page');
    }

    public function view(User $user, Page $page): bool
    {
        return $user->hasPermissionSafely('view_any_page');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionSafely('create_page');
    }

    public function update(User $user, Page $page): bool
    {
        return $user->hasPermissionSafely('update_page');
    }

    /**
     * Approve or return drafts that are in review.
     */
    public function review(User $user, Page $page): bool
    {
        return $user->hasPermissionSafely('review_page');
    }

    /**
     * Publish, schedule, unpublish, archive and unarchive.
     */
    public function publish(User $user, Page $page): bool
    {
        return $user->hasPermissionSafely('publish_page');
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->hasPermissionSafely('delete_page');
    }

    public function restore(User $user, Page $page): bool
    {
        return $user->hasPermissionSafely('restore_page');
    }

    /**
     * Content is only ever soft-deleted through the application.
     */
    public function forceDelete(User $user, Page $page): bool
    {
        return false;
    }
}
