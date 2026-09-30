<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Exceptions\PaystackException;
use Illuminate\Support\Facades\Http;

final readonly class CreatePaystackRefund
{
    /**
     * Queues a refund on Paystack. Its progress arrives later through the refund.* webhooks.
     *
     * @return array<string, mixed> The refund data (id, status, amount in minor units, currency…).
     *
     * @throws PaystackException
     */
    public function handle(string $transactionId, int $amountMinor, string $currency, string $merchantNote): array
    {
        $response = Http::paystack()->post('/refund', [
            'transaction' => $transactionId,
            'amount' => $amountMinor,
            'currency' => $currency,
            'merchant_note' => $merchantNote,
        ]);

        if (! $response->successful() || $response->json('status') !== true || ! is_array($response->json('data'))) {
            throw PaystackException::fromResponse($response, __('Paystack could not start the refund. Please try again.'));
        }

        return (array) $response->json('data');
    }
}
