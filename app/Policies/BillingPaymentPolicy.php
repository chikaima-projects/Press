<?php

namespace App\Policies;

use App\Models\BillingPayment;
use App\Models\User;

/**
 * Members see their own bank and crypto payments; super admins (who also
 * manage plans) review everyone's. Super admins pass through Gate::before.
 */
class BillingPaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, BillingPayment $payment): bool
    {
        return $user->id === $payment->user_id || $user->isSuperAdmin();
    }

    public function reviewPayments(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
