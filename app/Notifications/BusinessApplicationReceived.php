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
 * Confirms to the merchant that their application reached the review team.
 */
final class BusinessApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Business $business)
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
        return new SmsMessage("We've received your StalloHub application for {$this->business->name}. We'll text you once it's reviewed.");
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("We've received your application for {$this->business->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line('Thank you for applying to sell on '.config('app.name').". We've received your application for {$this->business->name}, and our team is now reviewing it.")
            ->line("In the meantime, you're welcome to continue adding products to your store. Your store will go live as soon as your application is approved, and we'll notify you by email once the review is complete.")
            ->action('Go to your dashboard', route('dashboard'));
    }
}
