<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/**
 * Account messages from StalloHub go to the business's own phone number, or to the person who
 * applied when the business has none.
 */
final readonly class TextBusiness
{
    public function handle(Business $business, Notification $notification): void
    {
        $phone = $business->phone ?? $business->creator?->phone;

        if (blank($phone)) {
            return;
        }

        Notifier::route('sms', $phone)->notify($notification);
    }
}
