<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\ApplyCoupon;
use App\Actions\RemoveCoupon;
use App\Http\Requests\ApplyCouponRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Staff adding or removing a coupon on an unpaid order.
 */
final class OrderCouponController extends Controller
{
    public function store(ApplyCouponRequest $request, Order $order, ApplyCoupon $applyCoupon): RedirectResponse
    {
        $this->authorize('update', $order);

        $applyCoupon->handle($order, $request->string('coupon_code')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon applied. Send the customer the link again so they see the new total.')]);

        return back();
    }

    public function destroy(Order $order, RemoveCoupon $removeCoupon): RedirectResponse
    {
        $this->authorize('update', $order);

        $removeCoupon->handle($order);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon removed.')]);

        return back();
    }
}
