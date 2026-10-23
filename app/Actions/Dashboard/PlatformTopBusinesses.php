<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Models\Business;
use App\Models\Order;

final readonly class PlatformTopBusinesses
{
    /**
     * @return list<array{id: string, name: string, slug: string, revenue: string, orders_count: int}>
     */
    public function handle(DashboardRange $range): array
    {
        $paidOrders = Order::query()
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$range->start(), $range->end()])
            ->get(['business_id', 'total']);

        if ($paidOrders->isEmpty()) {
            return [];
        }

        $grouped = $paidOrders->groupBy('business_id');

        $businessIds = $grouped->keys()->all();
        $businesses = Business::query()->whereIn('id', $businessIds)->get(['id', 'name', 'slug'])->keyBy('id');

        $results = [];

        foreach ($grouped as $businessId => $orders) {
            $business = $businesses->get($businessId);
            if ($business === null) {
                continue;
            }

            $revenue = (float) $orders->sum(fn (Order $order): float => (float) $order->total);
            $count = $orders->count();

            $results[] = [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'revenue' => number_format($revenue, 2, '.', ''),
                'orders_count' => $count,
                '_raw_rev' => $revenue,
            ];
        }

        usort($results, fn (array $a, array $b): int => $b['_raw_rev'] <=> $a['_raw_rev']);

        return array_map(function (array $item): array {
            unset($item['_raw_rev']);

            return $item;
        }, array_slice($results, 0, 5));
    }
}
