<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Business;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * The one warning a business gets before its store is paused for an overdue fee.
 */
final class SubscriptionFeeOverdue extends Notification implements ShouldQueue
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
        $pausesOn = $this->business->subscriptionGraceEndsOn()?->addDay()->format('j M');

        return new SmsMessage("StalloHub: the monthly fee for {$this->business->name} is overdue. Your store will be paused on {$pausesOn} unless it is paid. Our agent will call you. Help: ".config('app.support_email'));
    }
}
