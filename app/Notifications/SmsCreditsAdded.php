<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\SmsCreditTransaction;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class SmsCreditsAdded extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public SmsCreditTransaction $transaction)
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
        $transaction = $this->transaction;

        return new SmsMessage("StalloHub: {$transaction->credits} SMS credits added. Balance: {$transaction->balance_after}. We never ask for your PIN.");
    }
}
