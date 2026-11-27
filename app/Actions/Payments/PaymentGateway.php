<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Exceptions\PaymentProviderException;
use App\Models\Payment;

/**
 * The operations the app needs from whichever provider takes a payment.
 */
interface PaymentGateway
{
    /**
     * Opens the provider's hosted checkout for the payment and returns its URL.
     *
     * @throws PaymentProviderException
     */
    public function startCheckout(Payment $payment, string $returnUrl, string $customerEmail): string;

    /**
     * Asks the provider where the payment stands.
     *
     * @throws PaymentProviderException
     */
    public function checkPayment(Payment $payment): PaymentUpdate;
}
