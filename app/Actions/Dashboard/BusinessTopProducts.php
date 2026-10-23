<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Models\Business;
use App\Models\OrderItem;

final readonly class BusinessTopProducts
{
    /**
     * @return list<array{
     *     product_id: string,
     *     product_name: string,
     *     variation_name: string|null,
     *     units_sold: int,
     *     revenue: string|null,
     * }>
     */
    public function handle(Business $business, DashboardRange $range, bool $includeAmounts = true): array
    {
        $items = OrderItem::query()
            ->whereHas('order', function ($query) use ($business, $range): void {
                $query->where('business_id', $business->id)
                    ->where('payment_status', 'paid')
                    ->where('status', '!=', 'cancelled')
                    ->whereBetween('paid_at', [$range->start(), $range->end()]);
            })
            ->get(['product_id', 'product_name', 'variation_name', 'quantity', 'total']);

        if ($items->isEmpty()) {
            return [];
        }

        $grouped = $items->groupBy(fn (OrderItem $item): string => $item->product_id.':'.($item->variation_name ?? ''));

        $results = [];

        foreach ($grouped as $group) {
            $first = $group->first();
            if ($first === null) {
                continue;
            }

            $units = (int) $group->sum('quantity');
            $revenue = (float) $group->sum(fn (OrderItem $item): float => (float) $item->total);

            $results[] = [
                'product_id' => $first->product_id,
                'product_name' => $first->product_name,
                'variation_name' => $first->variation_name,
                'units_sold' => $units,
                'revenue' => $includeAmounts ? number_format($revenue, 2, '.', '') : null,
                '_raw_units' => $units,
            ];
        }

        usort($results, fn (array $a, array $b): int => $b['_raw_units'] <=> $a['_raw_units']);

        return array_map(function (array $item): array {
            unset($item['_raw_units']);

            return $item;
        }, array_slice($results, 0, 5));
    }
}
