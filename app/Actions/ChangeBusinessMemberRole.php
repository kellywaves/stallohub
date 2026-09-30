<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\User;

final readonly class ChangeBusinessMemberRole
{
    public function __construct(private WithinBusinessScope $withinBusiness)
    {
        //
    }

    /**
     * Replaces the member's roles in this business only; roles held in other businesses are untouched.
     */
    public function handle(Business $business, User $member, string $role): void
    {
        $this->withinBusiness->handle($business->id, fn () => $member->unsetRelation('roles')->syncRoles([$role]));

        $member->unsetRelation('roles');
    }
}
