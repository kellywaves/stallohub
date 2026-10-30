<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a customer paying on delivery that the shop has their order, with the link to follow it.
 */
final class OrderPlacedOnDelivery extends Notification implements ShouldQueue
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

        return new SmsMessage("{$order->business->name}: order #{$order->order_number} received ({$total}). Pay on delivery. Track & chat: {$url}");
    }
}
