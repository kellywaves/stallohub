<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Actions\Paystack\InitializePaystackTransaction;
use App\Actions\Paystack\VerifyPaystackTransaction;
use App\Concerns\CalculatesMoney;
use App\Models\Payment;

final readonly class PaystackGateway implements PaymentGateway
{
    use CalculatesMoney;

    public function __construct(
        private InitializePaystackTransaction $initialize,
        private VerifyPaystackTransaction $verify,
    ) {
        //
    }

    public function startCheckout(Payment $payment, string $returnUrl, string $customerEmail): string
    {
        return $this->initialize->handle([
            'amount' => self::toMinor($payment->amount),
            'email' => $customerEmail,
            'reference' => $payment->reference,
            'currency' => $payment->currency,
            'callback_url' => $returnUrl,
            'metadata' => [
                'order_id' => $payment->order_id,
                'business_id' => $payment->business_id,
            ],
        ]);
    }

    public function checkPayment(Payment $payment): PaymentUpdate
    {
        return PaymentUpdate::fromPaystack($this->verify->handle($payment->reference));
    }
}
