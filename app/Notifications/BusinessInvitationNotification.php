<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\BusinessInvitation;
use App\Models\Role;
use App\Notifications\Messages\SmsMessage;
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
     * Always by SMS, and by mail too when the invitation has an email address.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return method_exists($notifiable, 'routeNotificationFor') && filled($notifiable->routeNotificationFor('mail', $this))
            ? ['sms', 'mail']
            : ['sms'];
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms(object $notifiable): SmsMessage
    {
        $businessName = $this->invitation->business->name;
        $url = route('invitations.show', $this->plainToken);

        if ($this->invitation->role === Role::BUSINESS_OWNER) {
            return new SmsMessage("You've been invited to run {$businessName} on StalloHub. Open: {$url}");
        }

        $inviterName = $this->invitation->inviter->name ?? __('Someone');

        return new SmsMessage("{$inviterName} invited you to join {$businessName} on StalloHub. Open: {$url}");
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
                ->subject("Your business, {$businessName}, is ready on {$appName}")
                ->line("We're pleased to let you know that {$businessName} has been set up on {$appName}, and you have been added as the business owner.")
                ->line('To get started, please activate your account using the button below.')
                ->action('Activate your account', route('invitations.show', $this->plainToken));
        } else {
            $message
                ->subject("You're invited to join {$businessName} on {$appName}")
                ->line("You have been invited to join the {$businessName} team on {$appName}.")
                ->line('To accept and set up your account, please use the button below.')
                ->action('Accept invitation', route('invitations.show', $this->plainToken));
        }

        return $message
            ->line("For your security, this invitation will expire on {$this->invitation->expires_at->toFormattedDayDateString()}.")
            ->line("If you weren't expecting this invitation, you can safely ignore this email.");
    }
}
