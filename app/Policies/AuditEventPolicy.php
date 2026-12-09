<?php

namespace App\Policies;

use App\Models\User;

class AuditEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionSafely('view_audit_log');
    }
}
