<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Moolre\CreateMoolrePaymentLink;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\MoolreException;
use App\Models\Order;

/**
 * Starts an online payment for the order's current total and returns the Moolre checkout URL.
 */
final readonly class StartOrderPayment
{
    public function __construct(
        private OpenOnlinePayment $openPayment,
        private CreateMoolrePaymentLink $createLink,
    ) {
        //
    }

    /**
     * @throws InvalidOrderTransition when the order cannot be paid (closed, already paid, or online payments are off).
     * @throws MoolreException when Moolre cannot start the checkout.
     */
    public function handle(Order $order): string
    {
        $payment = $this->openPayment->handle($order);

        try {
            return $this->createLink->handle(
                $payment,
                route('public-orders.payments.return', $order->public_token),
                route('webhooks.moolre'),
                $this->openPayment->customerEmail($order),
            );
        } catch (MoolreException $exception) {
            $payment->update(['status' => PaymentAttemptStatus::Failed, 'metadata' => ['error' => $exception->getMessage()]]);

            throw $exception;
        }
    }
}
