<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Paystack\InitializePaystackTransaction;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\PaystackException;
use App\Models\Order;

/**
 * Starts an online payment for the order's current total and returns the Paystack checkout URL.
 */
final readonly class StartOrderPayment
{
    public function __construct(
        private OpenPaystackPayment $openPayment,
        private InitializePaystackTransaction $initializeTransaction,
    ) {
        //
    }

    /**
     * @throws InvalidOrderTransition when the order cannot be paid (closed, already paid, or no payout set up).
     * @throws PaystackException when Paystack cannot start the checkout.
     */
    public function handle(Order $order): string
    {
        $payment = $this->openPayment->handle($order);
        $payload = $this->openPayment->payload($payment);

        try {
            return $this->initializeTransaction->handle([
                ...$payload,
                'callback_url' => route('public-orders.payments.callback', $order->public_token),
                'channels' => ['mobile_money', 'card'],
                'metadata' => [
                    ...$payload['metadata'],
                    'cancel_action' => route('public-orders.show', $order->public_token),
                ],
            ]);
        } catch (PaystackException $exception) {
            $payment->update(['status' => PaymentAttemptStatus::Failed, 'metadata' => ['error' => $exception->getMessage()]]);

            throw $exception;
        }
    }
}
