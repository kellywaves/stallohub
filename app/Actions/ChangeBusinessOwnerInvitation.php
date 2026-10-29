<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class ChangeBusinessOwnerInvitation
{
    public function __construct(
        private RevokeBusinessInvitation $revokeInvitation,
        private InviteBusinessMember $inviteMember,
    ) {
        //
    }

    /**
     * @param  array{phone: string, name?: string|null, email?: string|null}  $owner
     */
    public function handle(Business $business, array $owner, User $admin): BusinessInvitation
    {
        return DB::transaction(function () use ($business, $owner, $admin): BusinessInvitation {
            $business->invitations()
                ->pending()
                ->where('role', Role::BUSINESS_OWNER)
                ->get()
                ->each(fn (BusinessInvitation $invitation) => $this->revokeInvitation->handle($invitation));

            return $this->inviteMember->handle($business, $owner, Role::BUSINESS_OWNER, $admin);
        });
    }
}
