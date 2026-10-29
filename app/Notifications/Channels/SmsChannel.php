<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use App\Actions\SendSms;
use Illuminate\Notifications\Notification;

final readonly class SmsChannel
{
    public function __construct(private SendSms $sendSms)
    {
        //
    }

    /**
     * Send the notification's `toSms()` message to the notifiable's SMS route.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        $phone = $notifiable->routeNotificationFor('sms', $notification);

        if (! is_string($phone) || $phone === '') {
            return;
        }

        /** @phpstan-ignore-next-line method defined by notifications that use this channel */
        $message = $notification->toSms($notifiable);

        $this->sendSms->handle($phone, $message->content);
    }
}
