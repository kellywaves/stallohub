<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\BusinessStatus;
use App\Models\Business;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the merchant the outcome of their review: approved, changes needed, or rejected.
 */
final class BusinessApplicationReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Business $business)
    {
        //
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
        $name = $this->business->name;
        $message = (new MailMessage)->greeting("Hello {$notifiable->name},");

        return match ($this->business->status) {
            BusinessStatus::Active => $message
                ->subject("{$name} is approved and live!")
                ->line("Good news: {$name} has been approved. Your store is now open to customers.")
                ->line('Share your store link on WhatsApp, Instagram and Facebook to start getting orders.')
                ->action('Open your dashboard', route('dashboard')),
            BusinessStatus::ChangesRequested => $message
                ->subject("Please update your application for {$name}")
                ->line('Our team reviewed your application and needs a few changes before it can go live:')
                ->line((string) $this->business->review_note)
                ->action('Update your application', route('onboarding.show')),
            default => $message
                ->subject("Your application for {$name}")
                ->line("We're sorry, we couldn't approve {$name}.")
                ->line('Reason: '.$this->business->review_note)
                ->line('You are welcome to apply again with a new application.'),
        };
    }
}
