<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Models\Business;
use App\Models\CouponRedemption;

final readonly class BusinessCouponPerformance
{
    /**
     * @return array{
     *     redemptions_count: int,
     *     total_discount: string,
     *     top_coupons: list<array{code: string, count: int, discount: string}>,
     * }
     */
    public function handle(Business $business, DashboardRange $range): array
    {
        $redemptions = CouponRedemption::query()
            ->whereNull('released_at')
            ->whereBetween('created_at', [$range->start(), $range->end()])
            ->whereHas('order', function ($query) use ($business): void {
                $query->where('business_id', $business->id);
            })
            ->with('coupon:id,code')
            ->get(['coupon_id', 'amount']);

        $totalCount = $redemptions->count();
        $totalDiscount = (float) $redemptions->sum(fn (CouponRedemption $r): float => (float) $r->amount);

        $grouped = $redemptions->groupBy('coupon_id');
        $topCoupons = [];

        foreach ($grouped as $group) {
            $first = $group->first();
            if ($first?->coupon === null) {
                continue;
            }

            $count = $group->count();
            $discount = (float) $group->sum(fn (CouponRedemption $r): float => (float) $r->amount);

            $topCoupons[] = [
                'code' => $first->coupon->code,
                'count' => $count,
                'discount' => number_format($discount, 2, '.', ''),
                '_count' => $count,
            ];
        }

        usort($topCoupons, fn (array $a, array $b): int => $b['_count'] <=> $a['_count']);

        return [
            'redemptions_count' => $totalCount,
            'total_discount' => number_format($totalDiscount, 2, '.', ''),
            'top_coupons' => array_map(function (array $item): array {
                unset($item['_count']);

                return $item;
            }, array_slice($topCoupons, 0, 3)),
        ];
    }
}
