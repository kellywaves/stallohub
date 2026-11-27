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
        private StartPayoutWaitingPeriod $startWaitingPeriod,
    ) {
        //
    }

    public function handle(Payment $payment): OrderPayout
    {
        $order = $payment->order;
        $payout = OrderPayout::query()->firstOrCreate(['order_id' => $order->id], [
            'business_id' => $payment->business_id,
            'payment_id' => $payment->id,
            'provider' => $payment->provider,
            ...$this->breakdown->handle($payment->amount, $payment->provider),
            'customer_phone' => $this->customerPhone($payment),
            'status' => OrderPayoutStatus::Held,
        ]);

        // Already delivered before the customer paid: start the waiting period (and text them) now.
        if ($order->fulfillment_status === FulfillmentStatus::Delivered) {
            $this->startWaitingPeriod->handle($order);
        }

        return $payout->refresh();
    }

    /**
     * Who gets the delivery confirmation code: the number that paid, as the provider reports it.
     * Nothing the vendor can type or edit counts (a vendor can place a storefront order with their
     * own number), so without one no code is sent and the payout waits out the full period.
     */
    private function customerPhone(Payment $payment): ?string
    {
        $payer = $payment->metadata['payer'] ?? null;

        if (! is_string($payer) || preg_match('/^\+?[\d\s-]{9,20}$/', mb_trim($payer)) !== 1) {
            return null;
        }

        // Providers report payers either locally ("0241234567") or already with the country code
        // ("233241234567"); only a local number takes the business's country.
        $digits = preg_replace('/\D+/', '', $payer) ?? '';
        $phone = mb_strlen($digits) >= 11 && ! str_starts_with($digits, '0')
            ? '+'.$digits
            : $this->normalizePhone->handle($payer, $payment->order->business->country);

        return preg_match('/^\+\d{10,15}$/', $phone) === 1 ? $phone : null;
    }
}
