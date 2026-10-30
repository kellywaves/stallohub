<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserStatus;
use App\Models\BusinessInvitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class RegisterUserFromInvitation
{
    public function __construct(private AcceptBusinessInvitation $acceptInvitation)
    {
        //
    }

    /**
     * Creates the account for someone opening an invitation link, which was texted to the
     * invitation phone and, when the invitation has an email, emailed there too.
     *
     * An SMS-only link proves the phone, so it is marked verified. When the link was also emailed
     * there is no telling which copy was opened, so neither is verified and the phone must be
     * confirmed by code; the inviter chose both values, so trusting the email would let a crafted
     * invitation claim someone else's address. The email is only copied when no other account
     * holds it; callers send people whose phone already has an account to log in instead.
     */
    public function handle(BusinessInvitation $invitation, string $name, string $password): User
    {
        return DB::transaction(function () use ($invitation, $name, $password): User {
            $email = $this->unclaimedEmail($invitation);

            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'phone' => $invitation->phone,
                'password' => $password,
                'status' => UserStatus::Active,
                'phone_verified_at' => $invitation->email === null ? now() : null,
            ]);

            $this->acceptInvitation->forNewAccount($invitation, $user);

            return $user;
        });
    }

    /**
     * The invitation email, unless another account (even an unverified or deleted one) already uses it.
     */
    private function unclaimedEmail(BusinessInvitation $invitation): ?string
    {
        if ($invitation->email === null) {
            return null;
        }

        $isTaken = User::withTrashed()
            ->whereRaw('lower(email) = ?', [mb_strtolower($invitation->email)])
            ->exists();

        return $isTaken ? null : $invitation->email;
    }
}
