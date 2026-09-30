<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * The merchant accepts an order before it is paid, typically one paid on delivery. A confirmed
 * order stops expiring and can be prepared; it completes once it is both delivered and paid.
 */
final readonly class ConfirmOrder
{
    public function __construct(private LockOrder $lockOrder)
    {
        //
    }

    /**
     * @throws InvalidOrderTransition when the order is not waiting to be confirmed.
     */
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $this->lockOrder->handle($order);

            if ($order->status !== OrderStatus::Pending) {
                throw new InvalidOrderTransition(__('Only pending orders can be confirmed.'));
            }

            $order->update([
                'status' => OrderStatus::Confirmed,
                'expires_at' => null,
            ]);

            return $order;
        });
    }
}
