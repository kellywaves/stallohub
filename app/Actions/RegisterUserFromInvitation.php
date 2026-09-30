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
     * The invitation link was delivered to this email address, so opening it proves ownership of the address.
     */
    public function handle(BusinessInvitation $invitation, string $name, string $password): User
    {
        return DB::transaction(function () use ($invitation, $name, $password): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $invitation->email,
                'phone' => $this->unclaimedPhone($invitation->phone),
                'password' => $password,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ]);

            $this->acceptInvitation->handle($invitation, $user);

            return $user;
        });
    }

    /**
     * Phone numbers are unique per user, so only carry it over when no other account already uses it.
     */
    private function unclaimedPhone(?string $phone): ?string
    {
        if ($phone === null || User::query()->where('phone', $phone)->exists()) {
            return null;
        }

        return $phone;
    }
}
