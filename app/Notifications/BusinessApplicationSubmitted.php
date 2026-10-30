<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Business;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells super-admins a merchant has submitted a business for review.
 */
final class BusinessApplicationSubmitted extends Notification implements ShouldQueue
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
        $applicant = $this->business->creator;

        $message = (new MailMessage)
            ->subject("New business application awaiting review: {$this->business->name}")
            ->greeting('Hello,')
            ->line("A new business application has been submitted for {$this->business->name} to sell on ".config('app.name').'.');

        if ($applicant !== null) {
            $message->line("Submitted by: {$applicant->name} (".($applicant->email ?? $applicant->phone).')');
        }

        return $message
            ->line('Please review the application at your earliest convenience so the merchant can get started.')
            ->action('Review application', route('admin.businesses.show', $this->business));
    }
}
