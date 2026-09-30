<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ApplyCoupon;
use App\Actions\RemoveCoupon;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApplyCouponRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The customer entering a coupon on their order link before paying. The link's secret token is
 * the only authorisation, as for the rest of the public order page.
 */
final class PublicOrderCouponController extends Controller
{
    public function store(ApplyCouponRequest $request, Order $order, ApplyCoupon $applyCoupon): RedirectResponse
    {
        $applyCoupon->handle($order, $request->string('coupon_code')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon applied.')]);

        return back();
    }

    public function destroy(Order $order, RemoveCoupon $removeCoupon): RedirectResponse
    {
        $removeCoupon->handle($order);

        return back();
    }
}
