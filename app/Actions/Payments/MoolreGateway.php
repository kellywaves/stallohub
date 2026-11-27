<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Actions\Moolre\CheckMoolrePayment;
use App\Actions\Moolre\CreateMoolrePaymentLink;
use App\Actions\Moolre\SendMoolreTransfer;
use App\Models\OrderPayout;
use App\Models\Payment;

final readonly class MoolreGateway implements PaymentGateway
{
    public function __construct(
        private CreateMoolrePaymentLink $createLink,
        private CheckMoolrePayment $check,
        private SendMoolreTransfer $sendTransfer,
        private ResolvePayoutDestination $destination,
    ) {
        //
    }

    public function startCheckout(Payment $payment, string $returnUrl, string $customerEmail): string
    {
        return $this->createLink->handle($payment, $returnUrl, route('webhooks.moolre'), $customerEmail);
    }

    public function checkPayment(Payment $payment): PaymentUpdate
    {
        return PaymentUpdate::fromMoolre($this->check->handle($payment->reference)['raw']);
    }

    public function sendTransfer(OrderPayout $payout): TransferResult
    {
        $destination = $this->destination->handle($payout->business);

        if (is_string($destination)) {
            return TransferResult::failed($destination);
        }

        return $this->sendTransfer->handle($payout, $destination['network'], $destination['number']);
    }
}
