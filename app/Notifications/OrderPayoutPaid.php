<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\OrderPayout;
use App\Models\User;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the business owners their share of an online-paid order has been sent to their payout account.
 */
final class OrderPayoutPaid extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public OrderPayout $payout)
    {
        $this->afterCommit();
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
        return new SmsMessage($this->summary());
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('You have been paid for an order')
            ->greeting("Hello {$notifiable->name},")
            ->line($this->summary())
            ->line("Order total {$this->payout->gross}, less StalloHub commission {$this->payout->commission} and payment fees {$this->payout->fee}.")
            ->action('View payouts', route('payouts.edit'));
    }

    private function summary(): string
    {
        $payout = $this->payout;
        $currency = $payout->payment->currency;

        return "{$payout->business->name}: {$currency} {$payout->net} for order #{$payout->order->order_number} was sent to {$payout->business->maskedPayoutAccount()}.";
    }
}
