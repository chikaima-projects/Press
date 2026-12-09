<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

/**
 * Post permissions. Authors (update_post without update_any_post) can only
 * see and edit their own posts and cannot publish.
 */
class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely('view_any_post');
    }

    public function view(User $user, Post $post): bool
    {
        return $this->owns($user, $post)
            || $user->hasPermissionSafely('update_any_post')
            || $user->hasPermissionSafely('review_post')
            || $user->hasPermissionSafely('publish_post');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionSafely('create_post');
    }

    public function update(User $user, Post $post): bool
    {
        return $user->hasPermissionSafely('update_any_post')
            || ($user->hasPermissionSafely('update_post') && $this->owns($user, $post));
    }

    /**
     * Credit a post to someone other than yourself.
     */
    public function assignAuthor(User $user): bool
    {
        return $user->hasPermissionSafely('update_any_post');
    }

    public function review(User $user, Post $post): bool
    {
        return $user->hasPermissionSafely('review_post');
    }

    public function publish(User $user, Post $post): bool
    {
        return $user->hasPermissionSafely('publish_post');
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->hasPermissionSafely('delete_post');
    }

    public function restore(User $user, Post $post): bool
    {
        return $user->hasPermissionSafely('restore_post');
    }

    public function forceDelete(User $user, Post $post): bool
    {
        return false;
    }

    private function owns(User $user, Post $post): bool
    {
        return $post->author_id !== null && $post->author_id === $user->getKey();
    }
}
