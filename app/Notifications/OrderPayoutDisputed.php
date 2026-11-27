<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\OrderPayout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells super-admins a customer reported an online-paid order as not received; its payout is frozen.
 */
final class OrderPayoutDisputed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public OrderPayout $payout)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->payout->order;
        $currency = $order->business->currency ?? 'GHS';

        $message = (new MailMessage)
            ->subject("Order #{$order->order_number} reported as not received")
            ->greeting('Hello,')
            ->line("The customer says they did not receive order #{$order->order_number} from {$order->business->name}.")
            ->line("The vendor's payout of {$currency} {$this->payout->net} is on hold until you refund the customer or pay the vendor.");

        if (filled($this->payout->dispute_note)) {
            $message->line('Customer note: '.$this->payout->dispute_note);
        }

        return $message->action('Review payouts', route('admin.orders.index'));
    }
}
