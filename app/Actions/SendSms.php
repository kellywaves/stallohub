<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\SmsDeliveryFailed;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class SendSms
{
    /**
     * Send a text message through Arkesel, or write it to the log when no API key is configured.
     *
     * @throws SmsDeliveryFailed
     */
    public function handle(string $phone, string $message): void
    {
        $key = config('services.arkesel.key');

        if (! is_string($key) || $key === '') {
            Log::info("SMS to {$phone}: {$message}");

            return;
        }

        try {
            $response = Http::withHeaders(['api-key' => $key])
                ->acceptJson()
                ->timeout(10)
                ->post((string) config('services.arkesel.url'), [
                    'sender' => (string) config('services.arkesel.sender_id'),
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
