<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Business;
use App\Models\User;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owners that the account their payouts go to was changed, so a change they did not
 * make is noticed before a payout is sent there. The account number is always masked.
 */
final class PayoutDetailsChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Business $business, public string $maskedAccount, public string $providerName)
    {
        //
    }

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return $notifiable->preferredChannels();
    }

    public function toSms(User $notifiable): SmsMessage
    {
        return new SmsMessage("{$this->business->name}: payouts will now go to {$this->providerName} {$this->maskedAccount}. If this wasn't you, contact StalloHub support right away.");
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Payout details changed for {$this->business->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("The account payouts for {$this->business->name} are sent to was changed. New account: {$this->providerName} {$this->maskedAccount}.")
            ->line("If you didn't make this change, contact StalloHub support right away.")
            ->action('Review payout settings', route('payouts.edit'));
    }
}
