<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Texted when an online-paid order is delivered: the customer confirms receipt, or reports a
 * missing order within the waiting period, from their order link.
 */
final class ConfirmOrderReceipt extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $code  The one-time code that confirms receipt; only its hash is stored.
     */
    public function __construct(public Order $order, public string $code)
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
        $order = $this->order;
        $url = route('public-orders.show', [$order->public_token, 'receipt' => $this->code]);
        $days = (int) config('services.payouts.release_after_days');

        return new SmsMessage("{$order->business->name} delivered order #{$order->order_number}. Got it? Confirm: {$url} Not received? Tell us within {$days} days from the same link.");
    }
}
