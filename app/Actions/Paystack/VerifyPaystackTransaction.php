<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Exceptions\PaystackException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final readonly class VerifyPaystackTransaction
{
    /**
     * Asks Paystack directly what happened to a transaction; never trust a redirect or its query string.
     *
     * @return array<string, mixed> The transaction data (status, amount in minor units, currency, channel, id…).
     *
     * @throws PaystackException
     */
    public function handle(string $reference): array
    {
        try {
            $response = Http::paystack()->get('/transaction/verify/'.rawurlencode($reference));
        } catch (ConnectionException) {
            throw new PaystackException(__('Could not reach the payment provider.'));
        }

        if (! $response->successful() || $response->json('status') !== true || ! is_array($response->json('data'))) {
            throw PaystackException::fromResponse($response, __('Could not confirm the payment with Paystack.'));
        }

        return (array) $response->json('data');
    }
}
