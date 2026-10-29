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

        $this->join($invitation, $user);
    }

    /**
     * Accepts on behalf of an account that was just created from the invitation link. Holding the
     * link is the proof here, so only the invitation itself is checked; the new account still has
     * to verify its phone before it can use the business.
     *
     * @throws AuthorizationException when the invitation itself can no longer be accepted.
     */
    public function forNewAccount(BusinessInvitation $invitation, User $user): void
    {
        $this->ensureCanBeAccepted($invitation);

        $this->join($invitation, $user);
    }

    /**
     * Explains why the invitation cannot be accepted, or returns null when it can.
     *
     * A mismatched user is refused before anything else so they learn nothing about someone else's invitation.
     * A user whose unverified phone matches is not a mismatch: they are told to verify it instead.
     * Without a user, only the invitation itself is checked (e.g. before showing the activation form).
     */
    public function refusalReason(BusinessInvitation $invitation, ?User $user = null): ?string
    {
        return match (true) {
            $invitation->business === null => __('This business is no longer available on :app.', ['app' => config('app.name')]),
            $user !== null && ! $invitation->isFor($user) && ! $this->awaitsPhoneVerification($invitation, $user) => __('This invitation was sent to :recipient. Log out and open the link again to accept it.', ['recipient' => $invitation->email ?? $invitation->phone]),
            $invitation->accepted_at !== null => __('This invitation has already been accepted.'),
            $invitation->revoked_at !== null => __('This invitation was cancelled. Ask the person who invited you for a new one.'),
            $invitation->expires_at->isPast() => __('This invitation has expired. Ask the person who invited you to resend it.'),
            $user !== null && $user->phone_verified_at === null => __('Verify your phone number before accepting.'),
            default => null,
        };
    }

    /**
     * The invitation was sent to this user's phone, which they have not verified yet.
     */
    public function awaitsPhoneVerification(BusinessInvitation $invitation, User $user): bool
    {
        return $user->phone_verified_at === null && $user->phone === $invitation->phone;
    }

    private function join(BusinessInvitation $invitation, User $user): void
    {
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
     * @throws AuthorizationException
     */
    private function ensureCanBeAccepted(BusinessInvitation $invitation, ?User $user = null): void
    {
        $reason = $this->refusalReason($invitation, $user);

        throw_if($reason !== null, AuthorizationException::class, $reason);
    }
}
