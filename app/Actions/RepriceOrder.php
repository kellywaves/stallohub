<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Validation\ValidationException;

/**
 * Works the coupon discount and total out again from the order's subtotal, manual discount and
 * tax. The coupon comes off after the manual discount and never takes the total below zero.
 */
final readonly class RepriceOrder
{
    use CalculatesMoney;

    /**
     * @throws ValidationException when the subtotal no longer reaches the coupon's minimum order.
     */
    public function handle(Order $order): Order
    {
        $subtotal = self::toMinor($order->subtotal);
        $manualDiscount = self::toMinor($order->discount);
        $couponDiscount = 0;

        $coupon = $order->coupon_id === null ? null : Coupon::withTrashed()->find($order->coupon_id);

        if ($coupon instanceof Coupon) {
            if ($coupon->minimum_order_amount !== null && $subtotal < self::toMinor($coupon->minimum_order_amount)) {
                throw ValidationException::withMessages(['coupon_code' => __('Coupon :code needs an order of at least :amount. Remove the coupon or add items.', [
                    'code' => $coupon->code,
                    'amount' => $coupon->minimum_order_amount,
                ])]);
            }

            $couponDiscount = min($coupon->discountFor($subtotal), $subtotal - $manualDiscount);

            $order->couponRedemptions()->whereNull('released_at')->update(['amount' => self::fromMinor($couponDiscount)]);
        }

        $order->update([
            'coupon_discount' => self::fromMinor($couponDiscount),
            'total' => self::fromMinor($subtotal + self::toMinor($order->tax) - $manualDiscount - $couponDiscount),
        ]);

        return $order;
    }
}
