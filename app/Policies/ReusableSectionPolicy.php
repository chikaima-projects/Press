<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Content\ReusableSections;

/**
 * Reusable sections: the manage_sections permission (Administrators).
 */
class ReusableSectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely(ReusableSections::ABILITY);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionSafely(ReusableSections::ABILITY);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionSafely(ReusableSections::ABILITY);
    }

    public function delete(User $user): bool
    {
        return $user->hasPermissionSafely(ReusableSections::ABILITY);
    }
}
