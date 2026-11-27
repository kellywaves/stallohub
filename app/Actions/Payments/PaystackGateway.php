<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Actions\Paystack\CreatePaystackTransferRecipient;
use App\Actions\Paystack\InitializePaystackTransaction;
use App\Actions\Paystack\SendPaystackTransfer;
use App\Actions\Paystack\VerifyPaystackTransaction;
use App\Concerns\CalculatesMoney;
use App\Models\OrderPayout;
use App\Models\Payment;

final readonly class PaystackGateway implements PaymentGateway
{
    use CalculatesMoney;

    public function __construct(
        private InitializePaystackTransaction $initialize,
        private VerifyPaystackTransaction $verify,
        private CreatePaystackTransferRecipient $recipient,
        private SendPaystackTransfer $sendTransfer,
        private ResolvePayoutDestination $destination,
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

    public function sendTransfer(OrderPayout $payout): TransferResult
    {
        $destination = $this->destination->handle($payout->business);

        if (is_string($destination)) {
            return TransferResult::failed($destination);
        }

        $recipientCode = $this->recipient->handle($payout->business, $destination['network'], $destination['number'], $destination['name'], $payout->payment->currency);

        return $this->sendTransfer->handle($payout, $recipientCode);
    }
}
