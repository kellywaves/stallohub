<?php

declare(strict_types=1);

namespace App\Actions\Moolre;

use App\Exceptions\MoolreException;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Creates a one-time Moolre payment link for the payment. The customer is sent to the returned
 * checkout URL; the result arrives through the webhook, never through the redirect.
 */
final readonly class CreateMoolrePaymentLink
{
    /**
     * Unpaid links expire so an abandoned checkout cannot be paid hours later at an old total.
     */
    private const int EXPIRES_AFTER_MINUTES = 60;

    /**
     * @throws MoolreException when Moolre cannot be reached or does not return a checkout URL.
     */
    public function handle(Payment $payment, string $redirectUrl, string $callbackUrl, string $email): string
    {
        try {
            $response = Http::moolre()->post('/embed/link', [
                'type' => 1,
                'amount' => $payment->amount,
                'email' => $email,
                'externalref' => $payment->reference,
                'currency' => $payment->currency,
                'accountnumber' => (string) config('services.moolre.account_number'),
                'reusable' => '0',
                'expiration_time' => self::EXPIRES_AFTER_MINUTES,
                'redirect' => $redirectUrl,
                'callback' => $callbackUrl,
                'metadata' => [
                    'order_id' => $payment->order_id,
                    'business_id' => $payment->business_id,
                ],
            ]);
        } catch (ConnectionException) {
            throw new MoolreException(__('Could not reach the payment provider. Please try again.'));
        }

        $url = $response->json('data.authorization_url');

        if ($response->json('status') !== 1 || ! is_string($url) || $url === '') {
            throw MoolreException::fromResponse($response, __('Could not start the payment. Please try again.'));
        }

        return $url;
    }
}
