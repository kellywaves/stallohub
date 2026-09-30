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
            ->subject("New business to review: {$this->business->name}")
            ->line("{$this->business->name} has applied to sell on ".config('app.name').'.');

        if ($applicant !== null) {
            $message->line("Applicant: {$applicant->name} ({$applicant->email})");
        }

        return $message->action('Review application', route('admin.businesses.show', $this->business));
    }
}
