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
     * An SMS-only link proves the phone, so it is marked verified. When the link was also emailed it
     * may have been opened from the inbox, so the email is verified and the phone must still be
     * confirmed by code. The email is only copied when no other account holds it; callers send
     * people whose phone already has an account to log in instead.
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
                'email_verified_at' => $email === null ? null : now(),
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
