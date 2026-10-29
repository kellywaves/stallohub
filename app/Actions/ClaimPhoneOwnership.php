<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Called when a one-time code proves control of a phone that was never verified. Anyone who
 * registered it earlier (and knows the password) is locked out so they cannot share the account.
 */
final readonly class ClaimPhoneOwnership
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'password' => null,
                'remember_token' => Str::random(60),
                'phone_verified_at' => now(),
            ])->save();

            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        });
    }
}
