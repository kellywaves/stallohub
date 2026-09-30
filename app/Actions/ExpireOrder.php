<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentAttemptStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

final readonly class ExpireOrder
{
    public function __construct(
        private LockOrder $lockOrder,
        private ReleaseOrderReservation $releaseReservation,
        private ReleaseOrderCoupon $releaseCoupon,
    ) {
        //
    }

    /**
     * Expires an order that was not paid before its hold ran out. Returns false (and does nothing)
     * if it was paid, cancelled or already expired in the meantime.
     */
    public function handle(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $this->lockOrder->handle($order);

            $isDue = $order->status === OrderStatus::Pending
                && ! $order->isPaid()
                && $order->fulfillment_status === FulfillmentStatus::Unfulfilled
                && $order->expires_at?->isPast()
                && ! $order->payments()
                    ->where('status', PaymentAttemptStatus::Pending)
                    ->where('created_at', '>', now()->subMinutes(Order::PAYMENT_GRACE_MINUTES))
                    ->exists();

            if (! $isDue) {
                return false;
            }

            $this->releaseReservation->handle($order, __('Order expired'));
            $this->releaseCoupon->handle($order);

            $order->update(['status' => OrderStatus::Expired]);

            return true;
        });
    }
}
