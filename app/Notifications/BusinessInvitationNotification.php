<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\BusinessInvitation;
use App\Models\Role;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class BusinessInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The plain token is only held here long enough to build the link; the database stores its hash.
     */
    public function __construct(
        public BusinessInvitation $invitation,
        public string $plainToken,
    ) {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $businessName = $this->invitation->business->name;
        $appName = config('app.name');

        $message = (new MailMessage)
            ->greeting($this->invitation->name === null ? 'Hello!' : "Hello {$this->invitation->name},");

        if ($this->invitation->role === Role::BUSINESS_OWNER) {
            $message
                ->subject("{$businessName} is ready on {$appName}")
                ->line("{$businessName} has been created on {$appName} and you have been added as its owner.")
                ->action('Activate your business account', route('invitations.show', $this->plainToken));
        } else {
            $message
                ->subject("You've been invited to join {$businessName}")
                ->line("You have been invited to join {$businessName} on {$appName}.")
                ->action('Accept invitation', route('invitations.show', $this->plainToken));
        }

        return $message->line("This link expires on {$this->invitation->expires_at->toFormattedDayDateString()}.");
    }
}
