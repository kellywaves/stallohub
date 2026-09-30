<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\CheckCoupon;
use App\Enums\BusinessStatus;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Checks a coupon a shopper types at checkout, so they see the discount before placing the order.
 * Anyone with the store link may check; the order is priced and the coupon re-checked on placing.
 */
final class StorefrontCouponCheckController extends Controller
{
    public function __invoke(Request $request, Business $business, CheckCoupon $checkCoupon): JsonResponse
    {
        abort_unless($business->status === BusinessStatus::Active, 404);

        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
        ]);

        return response()->json($checkCoupon->handle(
            $business,
            $validated['coupon_code'],
            customerPhone: $validated['customer_phone'] ?? null,
        ));
    }
}
