<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Models\Business;

final readonly class BusinessRevenueTrend
{
    /**
     * @return list<array{date: string, label: string, revenue: float, orders: int}>
     */
    public function handle(Business $business, DashboardRange $range): array
    {
        $orders = $business->orders()
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$range->start(), $range->end()])
            ->get(['total', 'paid_at']);

        $isHourly = $range->isHourly();
        $start = $range->start();
        $end = $range->end();

        $points = [];
        $cursor = $start;

        if ($isHourly) {
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m-d H:00');
                $label = $cursor->format('g A');
                $points[$key] = [
                    'date' => $key,
                    'label' => $label,
                    'revenue' => 0.0,
                    'orders' => 0,
                ];
                $cursor = $cursor->addHour();
            }

            foreach ($orders as $order) {
                if ($order->paid_at === null) {
                    continue;
                }
                $key = $order->paid_at->format('Y-m-d H:00');
                if (isset($points[$key])) {
                    $points[$key]['revenue'] += (float) $order->total;
                    $points[$key]['orders'] += 1;
                }
            }
        } else {
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m-d');
                $label = $cursor->format('M j');
                $points[$key] = [
                    'date' => $key,
                    'label' => $label,
                    'revenue' => 0.0,
                    'orders' => 0,
                ];
                $cursor = $cursor->addDay();
            }

            foreach ($orders as $order) {
                if ($order->paid_at === null) {
                    continue;
                }
                $key = $order->paid_at->format('Y-m-d');
                if (isset($points[$key])) {
                    $points[$key]['revenue'] += (float) $order->total;
                    $points[$key]['orders'] += 1;
                }
            }
        }

        return array_values(array_map(fn (array $point): array => [
            'date' => $point['date'],
            'label' => $point['label'],
            'revenue' => round($point['revenue'], 2),
            'orders' => $point['orders'],
        ], $points));
    }
}
