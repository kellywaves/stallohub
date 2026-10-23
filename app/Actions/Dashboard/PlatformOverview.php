<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Models\Business;
use App\Models\Order;
use App\Models\User;

final readonly class PlatformOverview
{
    /**
     * @return array{
     *     businesses: array{total: int, active: int, pending: int, under_review: int, suspended: int},
     *     users: array{total: int, new: int, new_delta: float|null},
     *     revenue: array{total: string, delta: float|null},
     *     orders: array{total: int, delta: float|null},
     * }
     */
    public function handle(DashboardRange $range): array
    {
        $businesses = Business::query()
            ->selectRaw("
                count(*) as total,
                count(case when status = 'active' then 1 end) as active,
                count(case when status in ('draft', 'pending') then 1 end) as pending,
                count(case when status in ('under_review', 'changes_requested') then 1 end) as under_review,
                count(case when status = 'suspended' then 1 end) as suspended
            ")
            ->first();

        $totalUsers = User::query()->count();

        $newUsersCurrent = User::query()
            ->whereBetween('created_at', [$range->start(), $range->end()])
            ->count();

        $newUsersPrevious = User::query()
            ->whereBetween('created_at', [$range->previousStart(), $range->previousEnd()])
            ->count();

        // Platform GMV in range (paid non-cancelled orders)
        $currentOrders = Order::query()
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$range->start(), $range->end()])
            ->get(['total']);

        $previousOrders = Order::query()
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$range->previousStart(), $range->previousEnd()])
            ->get(['total']);

        $currentRevenue = (float) $currentOrders->sum(fn (Order $order): float => (float) $order->total);
        $previousRevenue = (float) $previousOrders->sum(fn (Order $order): float => (float) $order->total);

        $currentOrdersCount = $currentOrders->count();
        $previousOrdersCount = $previousOrders->count();

        return [
            'businesses' => [
                'total' => (int) ($businesses?->total ?? 0),
                'active' => (int) ($businesses?->active ?? 0),
                'pending' => (int) ($businesses?->pending ?? 0),
                'under_review' => (int) ($businesses?->under_review ?? 0),
                'suspended' => (int) ($businesses?->suspended ?? 0),
            ],
            'users' => [
                'total' => $totalUsers,
                'new' => $newUsersCurrent,
                'new_delta' => $this->calculateDelta($newUsersCurrent, $newUsersPrevious),
            ],
            'revenue' => [
                'total' => number_format($currentRevenue, 2, '.', ''),
                'delta' => $this->calculateDelta($currentRevenue, $previousRevenue),
            ],
            'orders' => [
                'total' => $currentOrdersCount,
                'delta' => $this->calculateDelta($currentOrdersCount, $previousOrdersCount),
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
