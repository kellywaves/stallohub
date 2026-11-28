<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\SenderIdStatus;
use App\Models\SenderIdApplication;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class SenderIdReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public SenderIdApplication $application)
    {
        $this->afterCommit();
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
        $application = $this->application;

        if ($application->status === SenderIdStatus::Approved) {
            return new SmsMessage("StalloHub: your sender ID {$application->sender_id} is approved. Your customers now see it on your messages.");
        }

        return new SmsMessage("StalloHub: your sender ID {$application->sender_id} was not approved. {$application->review_note} You can apply with another name in Settings.");
    }
}
