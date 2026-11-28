<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\SendSms;
use App\Enums\DeliveryStatus;
use App\Exceptions\SmsDeliveryFailed;
use App\Models\BroadcastRecipient;
use DateTimeInterface;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\MaxExceptions;
use Illuminate\Queue\Middleware\RateLimited;
use Throwable;

/**
 * Sends one broadcast text and records whether Arkesel took it. A refusal Arkesel will repeat
 * (a 4xx other than 429, such as an invalid number) is recorded straight away; an outage or rate
 * limit is retried. Waiting for the shared rate limit is not a failure: the job keeps its place
 * for up to 12 hours, and only 3 real errors give up on the text.
 */
#[MaxExceptions(3)]
#[Backoff(60, 300)]
final class DeliverBroadcastSms implements ShouldQueue
{
    use Batchable;
    use Queueable;

    public function __construct(public readonly string $recipientId)
    {
        //
    }

    public function retryUntil(): DateTimeInterface
    {
        return now()->addHours(12);
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new RateLimited('broadcast-sms')];
    }

    public function handle(SendSms $sendSms): void
    {
        $recipient = BroadcastRecipient::query()->with('broadcast')->find($this->recipientId);

        if ($this->batch()?->cancelled() || ! $recipient instanceof BroadcastRecipient || $recipient->status !== DeliveryStatus::Pending) {
            return;
        }

        try {
            $sendSms->handle($recipient->phone, $recipient->message, $recipient->broadcast->sender_id);
        } catch (SmsDeliveryFailed $exception) {
            if (! $this->isPermanent($exception)) {
                throw $exception;
            }

            $this->recordFailure($exception);

            return;
        }

        $recipient->update(['status' => DeliveryStatus::Sent, 'sent_at' => now(), 'error' => null]);
    }

    /**
     * Records the error once every attempt has failed.
     */
    public function failed(?Throwable $exception): void
    {
        $this->recordFailure($exception);
    }

    private function isPermanent(SmsDeliveryFailed $exception): bool
    {
        $status = $exception->getCode();

        return $status >= 400 && $status < 500 && $status !== 429;
    }

    private function recordFailure(?Throwable $exception): void
    {
        BroadcastRecipient::query()
            ->whereKey($this->recipientId)
            ->where('status', DeliveryStatus::Pending)
            ->update([
                'status' => DeliveryStatus::Failed,
                'error' => mb_substr($exception?->getMessage() ?? 'Unknown error', 0, 1000),
            ]);
    }
}
