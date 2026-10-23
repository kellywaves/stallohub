<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Models\Business;
use App\Models\Order;

final readonly class BusinessRevenueSummary
{
    /**
     * @return array{
     *     revenue: array{total: string, delta: float|null},
     *     paid_orders: array{total: int, delta: float|null},
     *     average_order_value: array{total: string, delta: float|null},
     * }
     */
    public function handle(Business $business, DashboardRange $range): array
    {
        $currentOrders = $business->orders()
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$range->start(), $range->end()])
            ->get(['total']);

        $previousOrders = $business->orders()
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$range->previousStart(), $range->previousEnd()])
            ->get(['total']);

        $currentRevenue = (float) $currentOrders->sum(fn (Order $order): float => (float) $order->total);
        $previousRevenue = (float) $previousOrders->sum(fn (Order $order): float => (float) $order->total);

        $currentOrdersCount = $currentOrders->count();
        $previousOrdersCount = $previousOrders->count();

        $currentAov = $currentOrdersCount > 0 ? $currentRevenue / $currentOrdersCount : 0.0;
        $previousAov = $previousOrdersCount > 0 ? $previousRevenue / $previousOrdersCount : 0.0;

        return [
            'revenue' => [
                'total' => number_format($currentRevenue, 2, '.', ''),
                'delta' => $this->calculateDelta($currentRevenue, $previousRevenue),
            ],
            'paid_orders' => [
                'total' => $currentOrdersCount,
                'delta' => $this->calculateDelta($currentOrdersCount, $previousOrdersCount),
            ],
            'average_order_value' => [
                'total' => number_format($currentAov, 2, '.', ''),
                'delta' => $this->calculateDelta($currentAov, $previousAov),
            ],
        ];
    }

    private function calculateDelta(float|int $current, float|int $previous): ?float
    {
        if ((float) $previous === 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
