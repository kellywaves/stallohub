<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Models\BusinessInvitation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final readonly class AcceptBusinessInvitation
{
    public function __construct(
        private SwitchCurrentBusiness $switchBusiness,
        private WithinBusinessScope $withinBusiness,
    ) {
        //
    }

    /**
     * Makes the user a member of the invited business with the invited role.
     * An owner accepting activates a business that was waiting on them.
     *
     * @throws AuthorizationException when the invitation cannot be accepted by this user.
     */
    public function handle(BusinessInvitation $invitation, User $user): void
    {
        $this->ensureCanBeAccepted($invitation, $user);

        DB::transaction(function () use ($invitation, $user): void {
            $business = $invitation->business;

            $business->members()->syncWithoutDetaching([$user->id]);
            $this->withinBusiness->handle($business->id, fn () => $user->unsetRelation('roles')->assignRole($invitation->role));
            $user->unsetRelation('roles');

            $invitation->update(['accepted_at' => now()]);

            if ($invitation->role === Role::BUSINESS_OWNER && $business->status === BusinessStatus::Pending) {
                $business->update(['status' => BusinessStatus::Active]);
            }

            $this->switchBusiness->handle($user, $business);
        });
    }

    /**
     * Explains why the invitation cannot be accepted, or returns null when it can.
     *
     * A mismatched user is refused before anything else so they learn nothing about someone else's invitation.
     * Without a user, only the invitation itself is checked (e.g. before showing the activation form).
     */
    public function refusalReason(BusinessInvitation $invitation, ?User $user = null): ?string
    {
        return match (true) {
            $invitation->business === null => __('This business is no longer available on :app.', ['app' => config('app.name')]),
            $user !== null && ! $invitation->isFor($user) => __('This invitation was sent to :email. Log out and open the link again to accept it.', ['email' => $invitation->email]),
            $invitation->accepted_at !== null => __('This invitation has already been accepted.'),
            $invitation->revoked_at !== null => __('This invitation was cancelled. Ask the person who invited you for a new one.'),
            $invitation->expires_at->isPast() => __('This invitation has expired. Ask the person who invited you to resend it.'),
            $user !== null && ! $user->hasVerifiedEmail() => __('Verify your email address before accepting this invitation.'),
            default => null,
        };
    }

    /**
     * @throws AuthorizationException
     */
    private function ensureCanBeAccepted(BusinessInvitation $invitation, User $user): void
    {
        $reason = $this->refusalReason($invitation, $user);

        throw_if($reason !== null, AuthorizationException::class, $reason);
    }
}
