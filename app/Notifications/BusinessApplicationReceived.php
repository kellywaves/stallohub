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
 * Confirms to the merchant that their application reached the review team, and tells them the
 * monthly fee up front so a later call about it never sounds like a scam.
 */
final class BusinessApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Business $business)
    {
        //
    }

    /**
     * The monthly fee and how to pay it, for both application emails.
     */
    public static function feeLine(Business $business): string
    {
        return __('Selling on :app has a monthly fee, first paid within :days days of your store going live: :instructions. We text you a receipt from StalloHub for every payment, and we will never ask for your mobile money PIN.', [
            'app' => config('app.name'),
            'days' => config('app.subscription.grace_days'),
            'instructions' => $business->subscriptionPaymentInstructions(),
        ]);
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
        return new SmsMessage("We've received your StalloHub application for {$this->business->name}. We'll text you once it's reviewed. Monthly fee once live: {$this->business->subscriptionPaymentInstructions()}.");
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("We've received your application for {$this->business->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line('Thank you for applying to sell on '.config('app.name').". We've received your application for {$this->business->name}, and our team is now reviewing it.")
            ->line("In the meantime, you're welcome to continue adding products to your store. Your store will go live as soon as your application is approved, and we'll notify you by email once the review is complete.")
            ->line(self::feeLine($this->business))
            ->action('Go to your dashboard', route('dashboard'));
    }
}
