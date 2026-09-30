<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

/**
 * Checks a coupon code before an order exists, so the discount can be shown while the order is
 * put together. Nothing is reserved: the coupon is checked again, under lock, when the order is
 * saved. A customer not yet known by id is recognised by phone for once-per-customer coupons.
 */
final readonly class CheckCoupon
{
    public function __construct(
        private EnsureCouponUsable $ensureUsable,
        private NormalizePhoneNumber $normalizePhone,
    ) {
        //
    }

    /**
     * @return array{code: string, summary: string, type: string, value: string, maximum_discount: string|null, minimum_order_amount: string|null}
     *
     * @throws ValidationException (on coupon_code) when the code is unknown or cannot be used.
     */
    public function handle(Business $business, string $code, ?string $customerId = null, ?string $customerPhone = null): array
    {
        $coupon = $business->coupons()->withCode($code)->first();

        if (! $coupon instanceof Coupon) {
            throw EnsureCouponUsable::invalid(__('That coupon code is not valid.'));
        }

        if ($customerId === null && filled($customerPhone)) {
            $customerId = $business->customers()
                ->where('phone', $this->normalizePhone->handle($customerPhone, $business->country))
                ->value('id');
        }

        $this->ensureUsable->handle($coupon, $customerId);

        return [
            'code' => $coupon->code,
            'summary' => $coupon->summary($business->currency ?? 'GHS'),
            'type' => $coupon->type->value,
            'value' => $coupon->value,
            'maximum_discount' => $coupon->maximum_discount,
            'minimum_order_amount' => $coupon->minimum_order_amount,
        ];
    }
}
