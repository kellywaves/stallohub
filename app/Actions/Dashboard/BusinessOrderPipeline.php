<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Business;

final readonly class BusinessOrderPipeline
{
    /**
     * @return array{
     *     status: array<string, int>,
     *     payment_status: array<string, int>,
     *     fulfillment_status: array<string, int>,
     *     active_orders_count: int,
     * }
     */
    public function handle(Business $business): array
    {
        $orders = $business->orders()->get(['status', 'payment_status', 'fulfillment_status']);

        $statusCounts = [];
        foreach (OrderStatus::cases() as $case) {
            $statusCounts[$case->value] = 0;
        }

        $paymentStatusCounts = [];
        foreach (PaymentStatus::cases() as $case) {
            $paymentStatusCounts[$case->value] = 0;
        }

        $fulfillmentStatusCounts = [];
        foreach (FulfillmentStatus::cases() as $case) {
            $fulfillmentStatusCounts[$case->value] = 0;
        }

        $activeCount = 0;

        foreach ($orders as $order) {
            $statusVal = $order->status->value;
            $paymentVal = $order->payment_status->value;
            $fulfillmentVal = $order->fulfillment_status->value;

            if (isset($statusCounts[$statusVal])) {
                $statusCounts[$statusVal]++;
            }
            if (isset($paymentStatusCounts[$paymentVal])) {
                $paymentStatusCounts[$paymentVal]++;
            }
            if (isset($fulfillmentStatusCounts[$fulfillmentVal])) {
                $fulfillmentStatusCounts[$fulfillmentVal]++;
            }

            if (! $order->status->isFinal()) {
                $activeCount++;
            }
        }

        return [
            'status' => $statusCounts,
            'payment_status' => $paymentStatusCounts,
            'fulfillment_status' => $fulfillmentStatusCounts,
            'active_orders_count' => $activeCount,
        ];
    }
}
