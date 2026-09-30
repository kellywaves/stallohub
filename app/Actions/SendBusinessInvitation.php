<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BusinessInvitation;
use App\Notifications\BusinessInvitationNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Issues a fresh token and expiry for the invitation and emails the link, so any earlier link stops working.
 */
final readonly class SendBusinessInvitation
{
    public function handle(BusinessInvitation $invitation): BusinessInvitation
    {
        $plainToken = Str::random(64);

        $invitation->fill([
            'token' => BusinessInvitation::hashToken($plainToken),
            'expires_at' => now()->addDays(BusinessInvitation::EXPIRES_IN_DAYS),
        ])->save();

        Notification::route('mail', $invitation->email)
            ->notify(new BusinessInvitationNotification($invitation, $plainToken));

        return $invitation;
    }
}
