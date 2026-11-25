<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\PayoutRequestStatus;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the business owners a payout they requested was sent (with its reference) or rejected
 * (with the reason).
 */
final class PayoutRequestProcessed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public PayoutRequest $payoutRequest)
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
        return new SmsMessage($this->summary());
    }

    public function toMail(object $notifiable): MailMessage
    {
        $request = $this->payoutRequest;
        $paid = $request->status === PayoutRequestStatus::Paid;

        return (new MailMessage)
            ->subject($paid ? 'Your payout has been sent' : 'Your payout request was not approved')
            ->greeting("Hello {$notifiable->name},")
            ->line($this->summary())
            ->action('View payouts', route('payouts.edit'));
    }

    private function summary(): string
    {
        $request = $this->payoutRequest;
        $amount = "{$request->currency} {$request->amount}";

        return $request->status === PayoutRequestStatus::Paid
            ? "{$request->business->name}: your payout of {$amount} was sent to {$request->maskedAccount()}. Reference: {$request->reference}."
            : "{$request->business->name}: your payout request of {$amount} was not approved. Reason: {$request->note} The amount is back in your balance.";
    }
}
