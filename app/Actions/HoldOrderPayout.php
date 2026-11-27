<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderPayoutStatus;
use App\Models\OrderPayout;
use App\Models\Payment;

/**
 * Holds the vendor's share of an online payment that was applied to its order. Runs inside
 * ConfirmOnlinePayment's transaction; a second call for the same order returns the first payout.
 */
final readonly class HoldOrderPayout
{
    public function __construct(private CalculatePayoutBreakdown $breakdown)
    {
        //
    }

    public function handle(Payment $payment): OrderPayout
    {
        $order = $payment->order;
        $delivered = $order->fulfillment_status === FulfillmentStatus::Delivered;

        return OrderPayout::query()->firstOrCreate(['order_id' => $order->id], [
            'business_id' => $payment->business_id,
            'payment_id' => $payment->id,
            'provider' => $payment->provider,
            ...$this->breakdown->handle($payment->amount, $payment->provider),
            'status' => OrderPayoutStatus::Held,
            'delivered_at' => $delivered ? now() : null,
            'release_due_at' => $delivered ? now()->addDays((int) config('services.payouts.release_after_days')) : null,
        ]);
    }
}
