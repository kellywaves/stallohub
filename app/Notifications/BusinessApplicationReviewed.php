<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\User;
use App\Notifications\Messages\SmsMessage;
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
    public function via(User $notifiable): array
    {
        return $notifiable->preferredChannels();
    }

    public function toSms(User $notifiable): SmsMessage
    {
        $name = $this->business->name;

        return new SmsMessage(match ($this->business->status) {
            BusinessStatus::Active => "Good news! {$name} is now live on StalloHub. ".$this->feeReminder(),
            BusinessStatus::ChangesRequested => "Your StalloHub application for {$name} needs changes: ".route('onboarding.show'),
            default => "Your StalloHub application for {$name} was not approved: {$this->business->review_note}",
        });
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->business->name;
        $message = (new MailMessage)->greeting("Hello {$notifiable->name},");

        return match ($this->business->status) {
            BusinessStatus::Active => $message
                ->subject("Congratulations! {$name} is now live")
                ->line("We're delighted to let you know that your application for {$name} has been approved. Your store is now live and open to customers.")
                ->line('To start receiving orders, we recommend sharing your store link with your customers on WhatsApp, Instagram and Facebook.')
                ->line($this->hasPaidAhead() ? $this->feeReminder() : BusinessApplicationReceived::feeLine($this->business))
                ->action('Go to your dashboard', route('dashboard'))
                ->line('Thank you for choosing '.config('app.name').'. We look forward to supporting your growth.'),
            BusinessStatus::ChangesRequested => $message
                ->subject("Action required: please update your application for {$name}")
                ->line("Thank you for your application for {$name}. Our team has reviewed it and needs a few updates before your store can go live:")
                ->line((string) $this->business->review_note)
                ->line("Once you've made these changes, please resubmit your application and we'll review it promptly.")
                ->action('Update your application', route('onboarding.show')),
            default => $message
                ->subject("Update on your application for {$name}")
                ->line('Thank you for your interest in selling on '.config('app.name').". After careful review, we're unable to approve your application for {$name} at this time.")
                ->line('Reason: '.$this->business->review_note)
                ->line("You're welcome to submit a new application once the points above have been addressed. If you have any questions, our support team will be happy to help."),
        };
    }

    /**
     * A business that paid during review is told how long it is covered; anyone else gets the
     * fee, the deadline and where to pay.
     */
    private function feeReminder(): string
    {
        if ($this->hasPaidAhead()) {
            return __('Your monthly fee is paid until :date.', ['date' => $this->business->subscription_paid_until->format('j M Y')]);
        }

        return __('Please pay your first monthly fee within :days days: :instructions.', [
            'days' => config('app.subscription.grace_days'),
            'instructions' => $this->business->subscriptionPaymentInstructions(),
        ]);
    }

    private function hasPaidAhead(): bool
    {
        return $this->business->subscription_paid_until?->isAfter(today()) ?? false;
    }
}
