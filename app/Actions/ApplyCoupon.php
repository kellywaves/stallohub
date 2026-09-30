<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Puts a coupon on an unpaid order, replacing any coupon it already had. The coupon row is locked
 * while its limits are checked and a use is reserved, so two orders can never take its last use.
 */
final readonly class ApplyCoupon
{
    use CalculatesMoney;

    public function __construct(
        private LockOrder $lockOrder,
        private ReleaseOrderCoupon $releaseCoupon,
        private RepriceOrder $repriceOrder,
        private EnsureCouponUsable $ensureUsable,
    ) {
        //
    }

    /**
     * @throws ValidationException (on coupon_code) when the code is unknown or cannot be used on this order.
     */
    public function handle(Order $order, string $code): Order
    {
        return DB::transaction(function () use ($order, $code): Order {
            $this->lockOrder->handle($order);

            if ($order->status->isFinal() || $order->isPaid()) {
                throw EnsureCouponUsable::invalid(__('Coupons can only be added to unpaid orders.'));
            }

            $coupon = Coupon::query()
                ->where('business_id', $order->business_id)
                ->withCode($code)
                ->lockForUpdate()
                ->first();

            if ($coupon === null) {
                throw EnsureCouponUsable::invalid(__('That coupon code is not valid.'));
            }

            if ($order->coupon_id === $coupon->id) {
                return $order;
            }

            $this->ensureUsable->handle($coupon, $order->customer_id, self::toMinor($order->subtotal));

            $this->releaseCoupon->handle($order);

            $coupon->redemptions()->create([
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'amount' => '0.00',
            ]);

            $order->update(['coupon_id' => $coupon->id]);

            return $this->repriceOrder->handle($order);
        });
    }

    private static function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['coupon_code' => $message]);
    }

    private function ensureUsable(Coupon $coupon, Order $order): void
    {
        $availability = $coupon->availability();

        if ($availability['value'] !== 'active') {
            throw EnsureCouponUsable::invalid(match ($availability['value']) {
                'scheduled' => __('This coupon can be used from :date.', ['date' => $coupon->starts_at?->toFormattedDateString()]),
                'expired' => __('This coupon has expired.'),
                'used_up' => __('This coupon has been fully used.'),
                default => __('That coupon code is not valid.'),
            });
        }

        if ($coupon->minimum_order_amount !== null && self::toMinor($order->subtotal) < self::toMinor($coupon->minimum_order_amount)) {
            throw EnsureCouponUsable::invalid(__('This coupon needs an order of at least :amount.', ['amount' => $coupon->minimum_order_amount]));
        }

        if ($coupon->usage_limit_per_customer !== null && $order->customer_id !== null) {
            $customerUses = $coupon->activeRedemptions()->where('customer_id', $order->customer_id)->count();

            if ($customerUses >= $coupon->usage_limit_per_customer) {
                throw EnsureCouponUsable::invalid(__('This customer has already used this coupon.'));
            }
        }
    }
}
