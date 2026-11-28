<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class SmsCreditTransactionPolicy
{
    /**
     * Only super-admins record SMS credit top-ups; they pass through Gate::before.
     */
    public function create(User $user): bool
    {
        return false;
    }
}
