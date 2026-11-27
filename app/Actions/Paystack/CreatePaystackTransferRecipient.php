<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Actions\Payments\ResolvePayoutDestination;
use App\Enums\MobileMoneyNetwork;
use App\Exceptions\PaystackException;
use App\Models\Business;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * The Paystack transfer recipient for a business's mobile money payout account. Created once and
 * kept on the business; SaveBusinessPayout clears it when the details change, so a new one is made.
 */
final readonly class CreatePaystackTransferRecipient
{
    public function __construct(private ResolvePayoutDestination $destination)
    {
        //
    }

    /**
     * @throws PaystackException
     */
    public function handle(Business $business, MobileMoneyNetwork $network, string $localNumber, string $name, string $currency): string
    {
        // Reused only when it was made for the details as they are now; a change made while one was
        // being created leaves a code for the old details, which this then ignores.
        $fingerprint = $this->destination->fingerprint($business);

        if (filled($business->paystack_recipient_code) && $business->paystack_recipient_for === $fingerprint) {
            return $business->paystack_recipient_code;
        }

        try {
            $response = Http::paystack()->post('/transferrecipient', [
                'type' => 'mobile_money',
                'name' => $name,
                'account_number' => $localNumber,
                'bank_code' => $network->paystackBankCode(),
                'currency' => $currency,
            ]);
        } catch (ConnectionException) {
            throw new PaystackException(__('Could not reach the payment provider.'));
        }

        $code = $response->json('data.recipient_code');

        if (! $response->successful() || $response->json('status') !== true || ! is_string($code) || $code === '') {
            throw PaystackException::fromResponse($response, __('Paystack could not set up the payout account.'));
        }

        $business->forceFill(['paystack_recipient_code' => $code, 'paystack_recipient_for' => $fingerprint])->save();

        return $code;
    }
}
