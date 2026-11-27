<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\PaymentProviderException;
use App\Models\Order;

/**
 * Starts an online payment for the order's current total through the active provider and returns
 * its checkout URL.
 */
final readonly class StartOrderPayment
{
    public function __construct(private OpenOnlinePayment $openPayment)
    {
        //
    }

    /**
     * @throws InvalidOrderTransition when the order cannot be paid (closed, already paid, or online payments are off).
     * @throws PaymentProviderException when the provider cannot start the checkout.
     */
    public function handle(Order $order): string
    {
        $provider = PaymentProvider::active()
            ?? throw new InvalidOrderTransition(__('Online payment is not available right now. Pay as agreed with the shop.'));

        $payment = $this->openPayment->handle($order, $provider);

        try {
            return $provider->gateway()->startCheckout(
                $payment,
                route('public-orders.payments.return', $order->public_token),
                $this->openPayment->customerEmail($order),
            );
        } catch (PaymentProviderException $exception) {
            $payment->update(['status' => PaymentAttemptStatus::Failed, 'metadata' => ['error' => $exception->getMessage()]]);

            throw $exception;
        }
    }
}
