<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\BusinessInvitation;
use App\Notifications\BusinessInvitationNotification;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Issues a fresh token and expiry for the invitation and texts the link (and emails it when the
 * invitation has an email), so any earlier link stops working.
 *
 * Sends are limited per invitation with their own rate limiter keys, separate from the sign-in
 * code limits, so resending an invitation never stops the invitee from getting a login code.
 */
final readonly class SendBusinessInvitation
{
    /**
     * @throws ThrottleRequestsException when the invitation was sent too recently or too often today.
     */
    public function handle(BusinessInvitation $invitation): BusinessInvitation
    {
        $this->ensureNotThrottled($invitation);

        $plainToken = Str::random(64);

        $invitation->fill([
            'token' => BusinessInvitation::hashToken($plainToken),
            'expires_at' => now()->addDays(BusinessInvitation::EXPIRES_IN_DAYS),
        ])->save();

        $recipient = Notification::route('sms', $invitation->phone);

        if ($invitation->email !== null) {
            $recipient->route('mail', $invitation->email);
        }

        $recipient->notify(new BusinessInvitationNotification($invitation, $plainToken));

        foreach ($this->limits($invitation) as $key => [, $decaySeconds]) {
            RateLimiter::hit($key, $decaySeconds);
        }

        return $invitation;
    }

    /**
     * @throws ThrottleRequestsException
     */
    private function ensureNotThrottled(BusinessInvitation $invitation): void
    {
        if (! $invitation->exists) {
            return;
        }

        foreach ($this->limits($invitation) as $key => [$maxAttempts]) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw new ThrottleRequestsException(headers: ['Retry-After' => RateLimiter::availableIn($key)]);
            }
        }
    }

    /**
     * @return array<string, array{int, int}> max attempts and decay seconds, keyed by rate limiter key
     */
    private function limits(BusinessInvitation $invitation): array
    {
        return [
            "invite-minute:{$invitation->id}" => [1, 60],
            "invite-day:{$invitation->id}" => [5, 86400],
        ];
    }
}
