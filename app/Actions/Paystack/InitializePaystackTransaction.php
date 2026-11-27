<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Exceptions\PaystackException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final readonly class InitializePaystackTransaction
{
    /**
     * Starts a checkout on Paystack and returns the URL to send the customer to.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws PaystackException
     */
    public function handle(array $payload): string
    {
        try {
            $response = Http::paystack()->post('/transaction/initialize', $payload);
        } catch (ConnectionException) {
            throw new PaystackException(__('Could not reach the payment provider. Please try again.'));
        }

        $url = $response->json('data.authorization_url');

        if (! $response->successful() || $response->json('status') !== true || ! is_string($url)) {
            throw PaystackException::fromResponse($response, __('Online payment is not available right now. Please try again.'));
        }

        return $url;
    }
}
