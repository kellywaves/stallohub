<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Exceptions\PaystackException;
use Illuminate\Support\Facades\Http;

final readonly class ChargePaystackMobileMoney
{
    /**
     * Sends a mobile money approval prompt to the customer's phone. Paystack answers "pay_offline"
     * while it waits for the customer; the outcome arrives later through the webhook. "send_otp"
     * (the number needs a one-time code) and "success" (approved at once) are left to the caller.
     *
     * @param  array<string, mixed>  $payload  Must include mobile_money: {phone, provider}.
     * @return array<string, mixed> The charge data (status, display_text, reference).
     *
     * @throws PaystackException when Paystack refuses the charge or answers with anything but a prompt sent.
     */
    public function handle(array $payload): array
    {
        $response = Http::paystack()->post('/charge', $payload);

        $data = $response->json('data');

        if (! $response->successful() || $response->json('status') !== true || ! is_array($data)
            || ! in_array($data['status'] ?? null, ['pay_offline', 'pending', 'success', 'send_otp'], true)) {
            $message = is_array($data) && is_string($data['message'] ?? null) ? $data['message'] : null;

            throw $message !== null
                ? new PaystackException($message, $response->status())
                : PaystackException::fromResponse($response, __('Could not send the payment request. Please try again.'));
        }

        return $data;
    }
}
