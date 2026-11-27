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
    public function __construct(
        private CalculatePayoutBreakdown $breakdown,
        private NormalizePhoneNumber $normalizePhone,
    ) {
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
            'customer_phone' => $this->customerPhone($payment),
            'status' => OrderPayoutStatus::Held,
            'delivered_at' => $delivered ? now() : null,
            'release_due_at' => $delivered ? now()->addDays((int) config('services.payouts.release_after_days')) : null,
        ]);
    }

    /**
     * Who gets the delivery confirmation code: the number that paid, as the provider reports it,
     * or else the customer's phone as it is now. Fixed here because the vendor can edit customers.
     */
    private function customerPhone(Payment $payment): ?string
    {
        $payer = $payment->metadata['payer'] ?? null;

        if (is_string($payer) && preg_match('/\d{9,}/', $payer) === 1) {
            return $this->normalizePhone->handle($payer, $payment->order->business->country);
        }

        return $payment->order->customer?->phone;
    }
}
