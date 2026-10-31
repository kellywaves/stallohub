<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Business;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

final class StorePausedForOverdueFee extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Business $business)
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
        return new SmsMessage("StalloHub: {$this->business->name}'s store is paused because the monthly fee is overdue. Your products and orders are saved. To go live again, pay {$this->business->subscriptionPaymentInstructions()}.");
    }
}
