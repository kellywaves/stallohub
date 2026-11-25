<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Role;
use App\Models\User;

/**
 * The members holding the business-owner role, who are told about anything touching payouts.
 */
final readonly class ListBusinessOwners
{
    public function __construct(private WithinBusinessScope $withinBusiness)
    {
        //
    }

    /**
     * @return list<User>
     */
    public function handle(Business $business): array
    {
        return $this->withinBusiness->handle($business->id, fn (): array => $business->members()->get()
            ->filter(fn (User $member): bool => $member->unsetRelation('roles')->hasRole(Role::BUSINESS_OWNER))
            ->values()
            ->all());
    }
}
