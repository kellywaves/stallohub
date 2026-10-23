<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Order;

final readonly class BusinessActionQueue
{
    /**
     * @return array{
     *     to_confirm: list<array<string, mixed>>,
     *     to_fulfill: list<array<string, mixed>>,
     *     expiring_soon: list<array<string, mixed>>,
     * }
     */
    public function handle(Business $business, bool $includeAmounts = true): array
    {
        $toConfirm = $business->orders()
            ->where('status', OrderStatus::Pending)
            ->with('customer:id,name,phone')
            ->orderBy('created_at')
            ->limit(5)
            ->get();

        $toFulfill = $business->orders()
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Expired, OrderStatus::Completed])
            ->where(function ($query): void {
                $query->where('status', OrderStatus::Confirmed)
                    ->orWhere('payment_status', PaymentStatus::Paid);
            })
            ->where('fulfillment_status', '!=', FulfillmentStatus::Delivered)
            ->with('customer:id,name,phone')
            ->orderBy('created_at')
            ->limit(5)
            ->get();

        $expiringSoon = $business->orders()
            ->where('status', OrderStatus::Pending)
            ->where('payment_status', '!=', PaymentStatus::Paid)
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addHours(6)])
            ->with('customer:id,name,phone')
            ->orderBy('expires_at')
            ->limit(5)
            ->get();

        return [
            'to_confirm' => $toConfirm->map(fn (Order $order): array => $this->formatOrder($order, $includeAmounts))->values()->all(),
            'to_fulfill' => $toFulfill->map(fn (Order $order): array => $this->formatOrder($order, $includeAmounts))->values()->all(),
            'expiring_soon' => $expiringSoon->map(fn (Order $order): array => $this->formatOrder($order, $includeAmounts))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOrder(Order $order, bool $includeAmounts): array
    {
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'tracking_code' => $order->tracking_code,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_status' => $order->payment_status->value,
            'payment_status_label' => $order->payment_status->label(),
            'fulfillment_status' => $order->fulfillment_status->value,
            'fulfillment_status_label' => $order->fulfillment_status->label(),
            'total' => $includeAmounts ? $order->total : null,
            'created_at' => $order->created_at?->toIso8601String(),
            'expires_at' => $order->expires_at?->toIso8601String(),
            'customer' => $order->customer === null ? null : [
                'id' => $order->customer->id,
                'name' => $order->customer->name,
                'phone' => $order->customer->phone,
            ],
        ];
    }
}
