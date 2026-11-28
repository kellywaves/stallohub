<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class SenderIdApplicationPolicy
{
    /**
     * Sender IDs across businesses are reviewed by super-admins only; they pass through Gate::before.
     */
    public function review(User $user): bool
    {
        return false;
    }
}
