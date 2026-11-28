<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Exceptions\PaystackException;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Refunds a whole Paystack payment to the card or mobile money number it came from.
 */
final readonly class RefundPaystackPayment
{
    /**
     * @return string Paystack's refund id.
     *
     * @throws PaystackException
     */
    public function handle(Payment $payment): string
    {
        try {
            $response = Http::paystack()->post('/refund', ['transaction' => $payment->reference]);
        } catch (ConnectionException) {
            throw PaystackException::uncertain(__('Paystack did not answer, so the refund may have gone through.'));
        }

        if ($response->serverError()) {
            throw PaystackException::uncertain(__('Paystack had an error, so the refund may have gone through.'));
        }

        $id = $response->json('data.id');

        if (! $response->successful() || $response->json('status') !== true || ! is_scalar($id)) {
            throw PaystackException::fromResponse($response, __('Paystack could not refund this payment.'));
        }

        return (string) $id;
    }
}
