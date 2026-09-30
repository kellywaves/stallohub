<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Business;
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
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("We received your application for {$this->business->name}")
            ->greeting("Hello {$notifiable->name},")
            ->line('Thanks for applying to sell on '.config('app.name').". Our team is reviewing {$this->business->name}.")
            ->line('You can keep adding products while you wait. Your store goes live as soon as it is approved.')
            ->action('Go to your dashboard', route('dashboard'));
    }
}
