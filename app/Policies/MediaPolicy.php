<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely('view_any_media');
    }

    public function view(User $user, Media $media): bool
    {
        return $user->hasPermissionSafely('view_any_media');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionSafely('create_media');
    }

    public function update(User $user, Media $media): bool
    {
        return $user->hasPermissionSafely('update_media');
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->hasPermissionSafely('delete_media');
    }
}
