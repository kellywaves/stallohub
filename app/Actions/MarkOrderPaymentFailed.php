<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

final readonly class MarkOrderPaymentFailed
{
    public function __construct(private LockOrder $lockOrder)
    {
        //
    }

    /**
     * The order stays open: the customer can still pay, or a prepaid order will expire.
     *
     * @throws InvalidOrderTransition
     */
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $this->lockOrder->handle($order);

            if ($order->status->isFinal() || $order->isPaid()) {
                throw new InvalidOrderTransition(__('Only open, unpaid orders can have a failed payment.'));
            }

            $order->update(['payment_status' => PaymentStatus::Failed]);

            return $order;
        });
    }
}
