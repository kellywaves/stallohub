<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class InviteBusinessMember
{
    public function __construct(
        private RevokeBusinessInvitation $revokeInvitation,
        private SendBusinessInvitation $sendInvitation,
    ) {
        //
    }

    /**
     * Replaces any pending invitation for the same phone so only one working link exists per person.
     *
     * @param  array{phone: string, name?: string|null, email?: string|null}  $invitee
     */
    public function handle(Business $business, array $invitee, string $role, User $invitedBy): BusinessInvitation
    {
        return DB::transaction(function () use ($business, $invitee, $role, $invitedBy): BusinessInvitation {
            $business->invitations()
                ->pending()
                ->forPhone($invitee['phone'])
                ->get()
                ->each(fn (BusinessInvitation $invitation) => $this->revokeInvitation->handle($invitation));

            $invitation = $business->invitations()->make([
                'name' => $invitee['name'] ?? null,
                'email' => isset($invitee['email']) ? mb_strtolower($invitee['email']) : null,
                'phone' => $invitee['phone'],
                'role' => $role,
                'invited_by' => $invitedBy->id,
            ]);

            return $this->sendInvitation->handle($invitation);
        });
    }
}
