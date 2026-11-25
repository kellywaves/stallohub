<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class PayoutRequestPolicy
{
    /**
     * Every business's payout requests, with full account numbers, are for super-admins only;
     * they pass through Gate::before.
     */
    public function viewPlatform(User $user): bool
    {
        return false;
    }

    /**
     * Only super-admins mark payouts paid or rejected.
     */
    public function process(User $user): bool
    {
        return false;
    }
}
