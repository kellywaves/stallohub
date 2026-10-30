<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * The customer's receipt for any paid order, whether paid online, in cash on delivery, or up front.
 */
final class OrderPaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order)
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

    /**
     * Fits one 160-character SMS for most shop names. Plain characters only: a "₵" would cut the limit to 70.
     */
    public function toSms(object $notifiable): SmsMessage
    {
        $order = $this->order;
        $total = ($order->business->currency ?? 'GHS').' '.$order->total;
        $url = route('public-orders.show', $order->public_token);

        return new SmsMessage("{$order->business->name}: payment of {$total} received for order #{$order->order_number}. Track & chat: {$url}");
    }
}
