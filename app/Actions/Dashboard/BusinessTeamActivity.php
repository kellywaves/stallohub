<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Models\Business;
use App\Models\Order;
use App\Models\User;

final readonly class BusinessTeamActivity
{
    /**
     * @return list<array{
     *     user_id: int|null,
     *     name: string,
     *     email: string|null,
     *     orders_count: int,
     *     paid_orders_count: int,
     *     revenue: string|null,
     * }>
     */
    public function handle(Business $business, DashboardRange $range, bool $includeAmounts = true): array
    {
        $orders = $business->orders()
            ->whereNotNull('created_by')
            ->whereBetween('created_at', [$range->start(), $range->end()])
            ->get(['created_by', 'payment_status', 'total', 'status']);

        if ($orders->isEmpty()) {
            return [];
        }

        $grouped = $orders->groupBy('created_by');
        $userIds = $grouped->keys()->all();
        $users = User::query()->whereIn('id', $userIds)->get(['id', 'name', 'email'])->keyBy('id');

        $results = [];

        foreach ($grouped as $userId => $userOrders) {
            $user = $users->get($userId);
            if ($user === null) {
                continue;
            }

            $count = $userOrders->count();
            $paidOrders = $userOrders->where('payment_status', 'paid')->where('status', '!=', 'cancelled');
            $paidCount = $paidOrders->count();
            $revenue = (float) $paidOrders->sum(fn (Order $order): float => (float) $order->total);

            $results[] = [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'orders_count' => $count,
                'paid_orders_count' => $paidCount,
                'revenue' => $includeAmounts ? number_format($revenue, 2, '.', '') : null,
                '_count' => $count,
            ];
        }

        usort($results, fn (array $a, array $b): int => $b['_count'] <=> $a['_count']);

        return array_map(function (array $item): array {
            unset($item['_count']);

            return $item;
        }, $results);
    }
}
