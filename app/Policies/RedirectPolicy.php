<?php

namespace App\Policies;

use App\Models\Redirect;
use App\Models\User;

class RedirectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely('manage_redirects');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionSafely('manage_redirects');
    }

    public function update(User $user, Redirect $redirect): bool
    {
        return $user->hasPermissionSafely('manage_redirects');
    }

    public function delete(User $user, Redirect $redirect): bool
    {
        return $user->hasPermissionSafely('manage_redirects');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasPermissionSafely('manage_redirects');
    }
}
