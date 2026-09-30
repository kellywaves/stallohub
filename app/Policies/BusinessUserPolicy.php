<?php

declare(strict_types=1);

namespace App\Policies;

use App\Actions\WithinBusinessScope;
use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;

final readonly class BusinessUserPolicy
{
    public function __construct(private WithinBusinessScope $withinBusiness)
    {
        //
    }

    /**
     * Determine whether the user can view the members of their current business.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('members:view');
    }

    /**
     * Owners and the acting user themselves are off-limits, so nobody can lock the owner out or escalate themselves.
     */
    public function update(User $user, BusinessUser $membership): bool
    {
        return $user->can('members:update') && $this->isManageable($user, $membership);
    }

    public function delete(User $user, BusinessUser $membership): bool
    {
        return $user->can('members:remove') && $this->isManageable($user, $membership);
    }

    private function isManageable(User $user, BusinessUser $membership): bool
    {
        if ($membership->user_id === $user->id) {
            return false;
        }

        return ! $this->withinBusiness->handle(
            $membership->business_id,
            fn (): bool => $membership->user->unsetRelation('roles')->hasRole(Role::BUSINESS_OWNER),
        );
    }
}
