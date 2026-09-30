<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CancelOrder
{
    public function __construct(
        private LockOrder $lockOrder,
        private ReleaseOrderReservation $releaseReservation,
        private ReleaseOrderCoupon $releaseCoupon,
    ) {
        //
    }

    /**
     * @throws InvalidOrderTransition when the order is paid, already with a rider, or already closed.
     */
    public function handle(Order $order, ?User $actingUser = null): Order
    {
        return DB::transaction(function () use ($order, $actingUser): Order {
            $this->lockOrder->handle($order);

            if (! $order->canBeCancelled()) {
                throw new InvalidOrderTransition(match (true) {
                    $order->status->isFinal() => __('This order is already :status.', ['status' => mb_strtolower($order->status->label())]),
                    $order->isPaid() => __('Paid orders cannot be cancelled.'),
                    default => __('This order has already left the shop and cannot be cancelled.'),
                });
            }

            $this->releaseReservation->handle($order, __('Order cancelled'), $actingUser);
            $this->releaseCoupon->handle($order);

            $order->update(['status' => OrderStatus::Cancelled, 'expires_at' => null]);

            return $order;
        });
    }
}
