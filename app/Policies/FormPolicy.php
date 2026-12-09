<?php

namespace App\Policies;

use App\Models\User;

/**
 * Forms and their submissions: the manage_forms permission (Administrators).
 */
class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely('manage_forms');
    }

    public function view(User $user): bool
    {
        return $user->hasPermissionSafely('manage_forms');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionSafely('manage_forms');
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionSafely('manage_forms');
    }

    public function delete(User $user): bool
    {
        return $user->hasPermissionSafely('manage_forms');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasPermissionSafely('manage_forms');
    }
}
