<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Order;

/**
 * Gives the order's coupon use back to the coupon's limits (the order was cancelled, expired or
 * the coupon was removed). The redemption stays as a record of what happened.
 */
final readonly class ReleaseOrderCoupon
{
    public function handle(Order $order): void
    {
        $order->couponRedemptions()->whereNull('released_at')->update(['released_at' => now()]);
    }
}
