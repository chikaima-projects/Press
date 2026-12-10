<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Design\DesignPreview;

/**
 * Error pages: edited by whoever edits the design. They always exist, so
 * nobody creates or deletes them.
 */
class ErrorPagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely(DesignPreview::ABILITY);
    }

    public function update(User $user): bool
    {
        return $user->hasPermissionSafely(DesignPreview::ABILITY);
    }

    public function create(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return false;
    }
}
