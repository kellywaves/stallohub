<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class ChangeUserStatus
{
    /**
     * Move a user to the given status and record who did it and why.
     *
     * @throws ValidationException when the move is not allowed from the user's current status
     */
    public function handle(User $user, UserStatus $status, User $changedBy, ?string $reason = null): User
    {
        $fromStatus = $user->status;

        if (! $fromStatus->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => __('A :from account cannot be changed to :to.', [
                    'from' => mb_strtolower($fromStatus->label()),
                    'to' => mb_strtolower($status->label()),
                ]),
            ]);
        }

        return DB::transaction(function () use ($user, $status, $changedBy, $reason, $fromStatus): User {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->status !== $fromStatus) {
                throw ValidationException::withMessages([
                    'status' => __('This account status changed while you were working. Refresh the page and try again.'),
                ]);
            }

            $lockedUser->statusChanges()->create([
                'changed_by' => $changedBy->id,
                'from_status' => $fromStatus,
                'to_status' => $status,
                'reason' => $reason,
            ]);

            $lockedUser->forceFill(['status' => $status])->save();

            return $lockedUser;
        });
    }
}
