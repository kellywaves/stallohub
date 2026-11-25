<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class BusinessStatusReminder extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $channels
     */
    public function __construct(public Business $business, public BusinessStatus $status, private array $channels)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public function toSms(object $notifiable): SmsMessage
    {
        if ($this->status === BusinessStatus::Draft) {
            return new SmsMessage("StalloHub: finish setting up {$this->business->name} and submit it for review: ".route('onboarding.show'));
        }

        return new SmsMessage("StalloHub: {$this->business->name} is paused because its monthly fee is overdue. Pay {$this->business->subscriptionPaymentInstructions()} to bring your store back online.");
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->status === BusinessStatus::Draft) {
            return (new MailMessage)
                ->subject("Finish setting up {$this->business->name} on StalloHub")
                ->greeting('Hello,')
                ->line("Your application for {$this->business->name} is still a draft.")
                ->line('Complete the remaining details and submit it for review when you are ready.')
                ->action('Continue your application', route('onboarding.show'));
        }

        return (new MailMessage)
            ->subject("{$this->business->name} is paused: monthly fee overdue")
            ->greeting('Hello,')
            ->line("{$this->business->name} is still paused because its monthly fee is overdue.")
            ->line('Your products and orders are saved. Paying the fee will bring your store back online.')
            ->line('Payment instructions: '.$this->business->subscriptionPaymentInstructions())
            ->action('Open your dashboard', route('dashboard'));
    }
}
