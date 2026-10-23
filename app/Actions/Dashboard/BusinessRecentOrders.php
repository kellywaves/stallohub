<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\Business;
use App\Models\Order;

final readonly class BusinessRecentOrders
{
    /**
     * @return list<array<string, mixed>>
     */
    public function handle(Business $business, bool $includeAmounts = true): array
    {
        return $business->orders()
            ->latest()
            ->limit(8)
            ->with('customer:id,name,phone')
            ->withCount('items')
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'tracking_code' => $order->tracking_code,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'payment_status' => $order->payment_status->value,
                'payment_status_label' => $order->payment_status->label(),
                'fulfillment_status' => $order->fulfillment_status->value,
                'fulfillment_status_label' => $order->fulfillment_status->label(),
                'payment_method' => $order->payment_method->label(),
                'items_count' => (int) $order->getAttribute('items_count'),
                'total' => $includeAmounts ? $order->total : null,
                'created_at' => $order->created_at?->toIso8601String(),
                'customer' => $order->customer === null ? null : [
                    'id' => $order->customer->id,
                    'name' => $order->customer->name,
                    'phone' => $order->customer->phone,
                ],
            ])
            ->values()
            ->all();
    }
}
