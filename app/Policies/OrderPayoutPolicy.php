<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class OrderPayoutPolicy
{
    /**
     * Every business's held, disputed and failed payouts are for super-admins only; they pass through Gate::before.
     */
    public function viewPlatform(User $user): bool
    {
        return false;
    }

    /**
     * Only super-admins release, refund or record payouts by hand.
     */
    public function manage(User $user): bool
    {
        return false;
    }
}
