<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Notifications\BusinessStatusReminder;
use Illuminate\Support\Facades\Notification;

final readonly class SendBusinessStatusReminders
{
    public const int INTERVAL_DAYS = 7;

    public function handle(): int
    {
        $now = now()->toImmutable();
        $cutoff = $now->subDays(self::INTERVAL_DAYS);
        $sent = 0;

        Business::query()
            ->with('creator:id,name,email,phone')
            ->whereIn('status', [BusinessStatus::Draft, BusinessStatus::Paused])
            ->orderBy('id')
            ->lazyById(100)
            ->each(function (Business $business) use ($now, $cutoff, &$sent): void {
                $lastContact = $business->last_status_reminded_at;
                $initialReminderAnchor = $business->status === BusinessStatus::Draft
                    ? $business->created_at
                    : $business->updated_at;

                if ($lastContact !== null ? $lastContact->greaterThan($cutoff) : $initialReminderAnchor?->greaterThan($cutoff)) {
                    return;
                }

                $email = filled($business->email) ? $business->email : $business->creator?->email;
                $phone = filled($business->phone) ? $business->phone : $business->creator?->phone;
                $channels = array_values(array_filter([
                    filled($email) ? 'mail' : null,
                    filled($phone) ? 'sms' : null,
                ]));

                if ($channels === []) {
                    return;
                }

                $notification = new BusinessStatusReminder($business, $business->status, $channels);

                if (filled($email) && filled($phone)) {
                    Notification::route('mail', $email)
                        ->route('sms', $phone)
                        ->notify($notification);
                } elseif (filled($email)) {
                    Notification::route('mail', $email)->notify($notification);
                } else {
                    Notification::route('sms', $phone)->notify($notification);
                }

                $business->forceFill(['last_status_reminded_at' => $now])->saveQuietly();
                $sent++;
            });

        return $sent;
    }
}
