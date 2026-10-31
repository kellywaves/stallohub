<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * The business's receipt for a monthly fee paid to an agent. It comes from the StalloHub sender
 * ID, so a payment with no receipt is a sign the caller wasn't from StalloHub.
 */
final class SubscriptionPaymentReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public SubscriptionPayment $payment, public Business $business)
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
     * Plain characters only: a "₵" would cut the limit to 70.
     */
    public function toSms(object $notifiable): SmsMessage
    {
        $payment = $this->payment;
        $months = $payment->months === 1 ? '1 month' : "{$payment->months} months";

        $period = $payment->covers_until === null
            ? 'Starts when your store goes live.'
            : "Paid until {$payment->covers_until->format('j M Y')}.";

        return new SmsMessage("StalloHub receipt {$payment->receiptNumber()}: {$payment->currency} {$payment->amount} received from {$this->business->name} for {$months}. {$period} We never ask for your PIN.");
    }
}
