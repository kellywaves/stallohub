<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

/**
 * The checks a coupon must pass before it goes on an order: switched on, within its dates, not
 * used up, not already used by this customer and, when a subtotal is given, a large enough order.
 */
final readonly class EnsureCouponUsable
{
    use CalculatesMoney;

    public static function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['coupon_code' => $message]);
    }

    /**
     * @throws ValidationException (on coupon_code) with the reason the coupon cannot be used.
     */
    public function handle(Coupon $coupon, ?string $customerId, ?int $subtotalMinor = null): void
    {
        $availability = $coupon->availability();

        if ($availability['value'] !== 'active') {
            throw self::invalid(match ($availability['value']) {
                'scheduled' => __('This coupon can be used from :date.', ['date' => $coupon->starts_at?->toFormattedDateString()]),
                'expired' => __('This coupon has expired.'),
                'used_up' => __('This coupon has been fully used.'),
                default => __('That coupon code is not valid.'),
            });
        }

        if ($subtotalMinor !== null && $coupon->minimum_order_amount !== null && $subtotalMinor < self::toMinor($coupon->minimum_order_amount)) {
            throw self::invalid(__('This coupon needs an order of at least :amount.', ['amount' => $coupon->minimum_order_amount]));
        }

        if ($coupon->usage_limit_per_customer !== null && $customerId !== null) {
            $customerUses = $coupon->activeRedemptions()->where('customer_id', $customerId)->count();

            if ($customerUses >= $coupon->usage_limit_per_customer) {
                throw self::invalid(__('This customer has already used this coupon.'));
            }
        }
    }
}
