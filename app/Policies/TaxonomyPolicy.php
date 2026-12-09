<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Categories and tags. Anyone who writes posts may list them (to assign
 * them); only users with manage_taxonomy may change them.
 */
class TaxonomyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely('manage_taxonomy')
            || $user->hasPermissionSafely('create_post')
            || $user->hasPermissionSafely('update_any_post');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionSafely('manage_taxonomy');
    }

    public function update(User $user, Model $term): bool
    {
        return $user->hasPermissionSafely('manage_taxonomy');
    }

    public function delete(User $user, Model $term): bool
    {
        return $user->hasPermissionSafely('manage_taxonomy');
    }
}
