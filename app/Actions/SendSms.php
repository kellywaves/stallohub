<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\SmsDeliveryFailed;
use App\Notifications\LoggedSms;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use SmsCatcher\Storage\MessageRepository;
use Throwable;

final readonly class SendSms
{
    /**
     * Send a text message through the configured driver: Arkesel, or the log (and SMS catcher inbox).
     *
     * A null sender id sends as the platform's default (services.arkesel.sender_id).
     *
     * @throws SmsDeliveryFailed
     */
    public function handle(string $phone, string $message, ?string $senderId = null): void
    {
        $senderId ??= (string) config('services.arkesel.sender_id');
        $key = config('services.arkesel.key');

        if (config('services.sms.driver') === 'log' || ! is_string($key) || $key === '') {
            $this->log($phone, $message, $senderId);

            return;
        }

        $this->sendThroughArkesel($key, $phone, $message, $senderId);
    }

    /**
     * Write the message to the application log and, when the dev-only SMS catcher is installed, its inbox (/sms-catcher).
     */
    private function log(string $phone, string $message, string $senderId): void
    {
        Log::info("SMS to {$phone} from {$senderId}: {$message}");

        if (! class_exists(MessageRepository::class)) {
            return;
        }

        $recipient = (new AnonymousNotifiable)->route('sms', $phone);

        resolve(MessageRepository::class)->storeFromEvent(
            new NotificationSending($recipient, new LoggedSms($message), 'sms'),
        );
    }

    /**
     * @throws SmsDeliveryFailed
     */
    private function sendThroughArkesel(string $key, string $phone, string $message, string $senderId): void
    {
        try {
            $response = Http::withHeaders(['api-key' => $key])
                ->acceptJson()
                ->timeout(10)
                ->post((string) config('services.arkesel.url'), [
                    'sender' => $senderId,
                    'message' => $message,
                    'recipients' => [mb_ltrim($phone, '+')],
                ]);
        } catch (Throwable $exception) {
            throw SmsDeliveryFailed::unreachable($exception);
        }

        if ($response->failed() || $response->json('status') !== 'success') {
            throw SmsDeliveryFailed::fromResponse($response);
        }
    }
}
