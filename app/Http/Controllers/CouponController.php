<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Requests\SaveCouponRequest;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CouponController extends Controller
{
    use ResolvesCurrentBusiness;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Coupon::class);

        $business = $this->currentBusiness();
        $query = $business->coupons()->withCount('activeRedemptions')->getQuery();

        $this->applySearch($query, $request, ['columns' => ['code']]);

        $coupons = $query->latest()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (Coupon $coupon): array => $this->listItem($coupon, $business->currency ?? 'GHS'));

        return Inertia::render('coupons/index', [
            'coupons' => $coupons,
            'filters' => $request->only(['search', 'per_page']),
            'typeOptions' => CouponType::options(),
        ]);
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $coupon = $this->currentBusiness()->coupons()->create($request->couponAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon :code created.', ['code' => $coupon->code])]);

        return back();
    }

    public function show(Request $request, Coupon $coupon): Response
    {
        $this->authorize('view', $coupon);

        $currency = $this->currentBusiness()->currency ?? 'GHS';
        $coupon->loadCount('activeRedemptions');

        $paidUses = $coupon->activeRedemptions()
            ->whereHas('order', fn (Builder $order): Builder => $order->where('payment_status', PaymentStatus::Paid));

        $redemptions = $coupon->redemptions()
            ->with('order:id,order_number,status,payment_status', 'customer:id,name,phone')
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (CouponRedemption $redemption): array => [
                'id' => $redemption->id,
                'amount' => $redemption->amount,
                'released_at' => $redemption->released_at?->toIso8601String(),
                'created_at' => $redemption->created_at?->toIso8601String(),
                'customer' => $redemption->customer?->only(['id', 'name', 'phone']),
                'order' => $redemption->order === null ? null : [
                    'id' => $redemption->order->id,
                    'order_number' => $redemption->order->order_number,
                    'status' => $redemption->order->status->value,
                    'payment_status' => $redemption->order->payment_status->value,
                ],
            ]);

        return Inertia::render('coupons/show', [
            'coupon' => $this->listItem($coupon, $currency),
            'stats' => [
                'active_uses' => $coupon->getAttribute('active_redemptions_count'),
                'paid_uses' => (clone $paidUses)->count(),
                'discount_given' => number_format((float) (clone $paidUses)->sum('amount'), 2, '.', ''),
            ],
            'redemptions' => $redemptions,
            'typeOptions' => CouponType::options(),
        ]);
    }

    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->couponAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon :code updated.', ['code' => $coupon->code])]);

        return back();
    }

    /**
     * Soft-deleted, so orders that used it still show its code. From the list it goes back to the
     * same page and search; from the coupon's own page (now gone) it goes to the list.
     */
    public function destroy(Request $request, Coupon $coupon): RedirectResponse
    {
        $this->authorize('delete', $coupon);

        $coupon->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Coupon :code deleted.', ['code' => $coupon->code])]);

        $previous = parse_url(url()->previous(), PHP_URL_PATH);

        return $previous === parse_url(route('coupons.index'), PHP_URL_PATH)
            ? back()
            : to_route('coupons.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function listItem(Coupon $coupon, string $currency): array
    {
        $activeUses = (int) $coupon->getAttribute('active_redemptions_count');

        return [
            ...$coupon->only([
                'id', 'code', 'value', 'minimum_order_amount', 'maximum_discount',
                'usage_limit', 'usage_limit_per_customer', 'created_at',
            ]),
            'type' => $coupon->type->value,
            'status' => $coupon->status->value,
            'starts_at' => $coupon->starts_at?->toIso8601String(),
            'expires_at' => $coupon->expires_at?->toIso8601String(),
            'summary' => $coupon->summary($currency),
            'active_uses' => $activeUses,
            'availability' => $coupon->availability($activeUses),
            'is_active' => $coupon->status === CouponStatus::Active,
        ];
    }
}
