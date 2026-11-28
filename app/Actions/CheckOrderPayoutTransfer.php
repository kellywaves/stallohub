<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Paystack\VerifyPaystackTransfer;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentProvider;
use App\Exceptions\InvalidOrderTransition;
use App\Models\OrderPayout;

/**
 * A super-admin asks the provider about a transfer that has been "sending" too long. Paystack can be
 * asked; Moolre's docs show no transfer status endpoint, so for Moolre this returns null and the
 * admin checks the Moolre dashboard.
 */
final readonly class CheckOrderPayoutTransfer
{
    public function __construct(
        private VerifyPaystackTransfer $verifyPaystack,
        private ApplyTransferUpdate $applyUpdate,
    ) {
        //
    }

    /**
     * @return OrderPayout|null The payout after the provider's answer, or null when the provider cannot be asked.
     *
     * @throws InvalidOrderTransition when the payout is not being sent.
     */
    public function handle(OrderPayout $payout): ?OrderPayout
    {
        if ($payout->status !== OrderPayoutStatus::Releasing || $payout->transfer_reference === null) {
            throw new InvalidOrderTransition(__('Only payouts being sent can be checked.'));
        }

        if ($payout->provider !== PaymentProvider::Paystack) {
            return null;
        }

        $result = $this->verifyPaystack->handle($payout->transfer_reference);

        return $this->applyUpdate->handle(
            $payout->transfer_reference,
            $result,
            'transfer.check',
            reversed: $result->message === 'reversed',
        ) ?? $payout->refresh();
    }
}
