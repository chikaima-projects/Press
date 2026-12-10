<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Comments\Comments;

/**
 * Comments: the moderate_comments permission (Administrators and Editors).
 * Comments come from the website, never the admin; moderators reply instead.
 */
class CommentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }

    public function create(): bool
    {
        return false;
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }

    public function delete(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }

    public function restore(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }

    public function restoreAny(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }

    public function forceDelete(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->hasPermissionSafely(Comments::ABILITY);
    }
}
