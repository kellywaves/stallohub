<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Notifications\Messages\SmsMessage;
use Illuminate\Notifications\Notification;

/**
 * Carries a text message sent through the log driver into the SMS catcher inbox.
 */
final class LoggedSms extends Notification
{
    public function __construct(public readonly string $content)
    {
        //
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['sms'];
    }

    public function toSms(object $notifiable): SmsMessage
    {
        return new SmsMessage($this->content);
    }
}
