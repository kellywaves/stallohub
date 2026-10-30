<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Called when a one-time code proves control of a phone that was never verified. Anyone who
 * registered it earlier is locked out: everything they could have set up (password, 2FA, passkeys,
 * email, sessions) is removed so they cannot share the account.
 */
final readonly class ClaimPhoneOwnership
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $previousEmail = $user->email;

            $user->forceFill([
                'password' => null,
                'remember_token' => Str::random(60),
                'phone_verified_at' => now(),
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'email' => null,
                'email_verified_at' => null,
            ])->save();

            $user->passkeys()->delete();

            if ($previousEmail !== null) {
                DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $previousEmail)->delete();
            }

            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        });
    }
}
