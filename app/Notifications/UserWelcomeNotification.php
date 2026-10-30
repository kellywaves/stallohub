<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use App\Notifications\Messages\SmsMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when someone creates an account for a person from the users list. The account has
 * no password: the person signs in with their phone number and a code sent by SMS.
 */
final class UserWelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return $notifiable->email === null ? ['sms'] : ['sms', 'mail'];
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms(User $notifiable): SmsMessage
    {
        return new SmsMessage("You've been added to StalloHub. Log in with your phone number at ".route('login').". We'll text you a code.");
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to '.config('app.name'))
            ->markdown('mail.welcome', [
                'name' => $notifiable->name,
                'phone' => $notifiable->phone,
                'loginUrl' => route('login'),
            ]);
    }
}
