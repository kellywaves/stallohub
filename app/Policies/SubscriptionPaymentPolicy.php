<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class SubscriptionPaymentPolicy
{
    /**
     * Subscription payment records across businesses are for super-admins only.
     */
    public function viewPlatform(User $user): bool
    {
        return false;
    }
}
