<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CheckCoupon;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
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

    public function __invoke(Request $request, CheckCoupon $checkCoupon): JsonResponse
    {
        $this->authorize('create', Order::class);

        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
            'customer_id' => ['nullable', 'string'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
        ]);

        return response()->json($checkCoupon->handle(
            $this->currentBusiness(),
            $validated['coupon_code'],
            $validated['customer_id'] ?? null,
            $validated['customer_phone'] ?? null,
        ));
    }
}
