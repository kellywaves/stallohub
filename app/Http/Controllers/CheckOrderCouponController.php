<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\EnsureCouponUsable;
use App\Actions\NormalizePhoneNumber;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Checks a coupon code while an order is being created, so staff see the discount before saving.
 * It returns the coupon's rules so the page can work the discount out as items change; the order
 * itself is only priced (and the coupon re-checked) when it is saved.
 */
final class CheckOrderCouponController extends Controller
{
    use ResolvesCurrentBusiness;

    public function __invoke(Request $request, EnsureCouponUsable $ensureUsable, NormalizePhoneNumber $normalizePhone): JsonResponse
    {
        $this->authorize('create', Order::class);

        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
            'customer_id' => ['nullable', 'string'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
        ]);

        $business = $this->currentBusiness();
        $coupon = $business->coupons()->withCode($validated['coupon_code'])->first();

        if (! $coupon instanceof Coupon) {
            throw EnsureCouponUsable::invalid(__('That coupon code is not valid.'));
        }

        $customerId = $validated['customer_id'] ?? null;

        if ($customerId === null && filled($validated['customer_phone'] ?? null)) {
            $customerId = $business->customers()
                ->where('phone', $normalizePhone->handle($validated['customer_phone'], $business->country))
                ->value('id');
        }

        $ensureUsable->handle($coupon, $customerId);

        return response()->json([
            'code' => $coupon->code,
            'summary' => $coupon->summary($business->currency ?? 'GHS'),
            'type' => $coupon->type->value,
            'value' => $coupon->value,
            'maximum_discount' => $coupon->maximum_discount,
            'minimum_order_amount' => $coupon->minimum_order_amount,
        ]);
    }
}
