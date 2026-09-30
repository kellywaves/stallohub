<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class RemoveCoupon
{
    public function __construct(
        private LockOrder $lockOrder,
        private ReleaseOrderCoupon $releaseCoupon,
        private RepriceOrder $repriceOrder,
    ) {
        //
    }

    /**
     * @throws ValidationException when the order is already paid or closed.
     */
    public function handle(Order $order): Order
    {
        return DB::transaction(function () use ($order): Order {
            $this->lockOrder->handle($order);

            if ($order->status->isFinal() || $order->isPaid()) {
                throw ValidationException::withMessages(['coupon_code' => __('The coupon on a paid or closed order cannot be removed.')]);
            }

            $this->releaseCoupon->handle($order);

            $order->update(['coupon_id' => null]);

            return $this->repriceOrder->handle($order);
        });
    }
}
