<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class RemoveBusinessMember
{
    public function __construct(private WithinBusinessScope $withinBusiness)
    {
        //
    }

    /**
     * Removes the membership and every role the member held in this business.
     */
    public function handle(Business $business, User $member): void
    {
        DB::transaction(function () use ($business, $member): void {
            $this->withinBusiness->handle($business->id, fn () => $member->unsetRelation('roles')->syncRoles([]));
            $member->unsetRelation('roles');

            $business->members()->detach($member->id);
        });
    }
}
