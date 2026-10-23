<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Models\Business;
use App\Models\Order;

final readonly class BusinessCustomerMix
{
    /**
     * @return array{
     *     new_customers: int,
     *     returning_customers: int,
     *     total_active_customers: int,
     *     repeat_rate: float,
     * }
     */
    public function handle(Business $business, DashboardRange $range): array
    {
        $customerIds = $business->orders()
            ->whereNotNull('customer_id')
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->whereBetween('paid_at', [$range->start(), $range->end()])
            ->distinct()
            ->pluck('customer_id')
            ->all();

        if (empty($customerIds)) {
            return [
                'new_customers' => 0,
                'returning_customers' => 0,
                'total_active_customers' => 0,
                'repeat_rate' => 0.0,
            ];
        }

        $priorOrderCustomerIds = Order::query()
            ->where('business_id', $business->id)
            ->whereIn('customer_id', $customerIds)
            ->where('payment_status', 'paid')
            ->where('status', '!=', 'cancelled')
            ->where('paid_at', '<', $range->start())
            ->distinct()
            ->pluck('customer_id')
            ->flip()
            ->all();

        $returning = 0;
        $new = 0;

        foreach ($customerIds as $customerId) {
            if (isset($priorOrderCustomerIds[$customerId])) {
                $returning++;
            } else {
                $new++;
            }
        }

        $total = count($customerIds);
        $repeatRate = $total > 0 ? round(($returning / $total) * 100, 1) : 0.0;

        return [
            'new_customers' => $new,
            'returning_customers' => $returning,
            'total_active_customers' => $total,
            'repeat_rate' => $repeatRate,
        ];
    }
}
