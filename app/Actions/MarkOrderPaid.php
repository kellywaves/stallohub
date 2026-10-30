<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderPaymentReceived;
use Illuminate\Support\Facades\DB;

final readonly class MarkOrderPaid
{
    public function __construct(
        private LockOrder $lockOrder,
        private CompleteOrderIfFulfilled $completeIfFulfilled,
        private TextOrderCustomer $textCustomer,
    ) {
        //
    }

    /**
     * A pending (prepaid) order is confirmed by payment and stops expiring. A delivered
     * pay-on-delivery order completes here. The customer is texted a receipt once the payment is saved.
     *
     * @throws InvalidOrderTransition
     */
    public function handle(Order $order, ?User $actingUser = null): Order
    {
        return DB::transaction(function () use ($order, $actingUser): Order {
            $this->lockOrder->handle($order);

            if ($order->status->isFinal() || $order->isPaid()) {
                throw new InvalidOrderTransition(__('Only open, unpaid orders can be marked as paid.'));
            }

            $order->update([
                'payment_status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'status' => OrderStatus::Confirmed,
                'expires_at' => null,
            ]);

            $this->completeIfFulfilled->handle($order, $actingUser);
            $this->textCustomer->handle($order, new OrderPaymentReceived($order));

            return $order;
        });
    }
}
