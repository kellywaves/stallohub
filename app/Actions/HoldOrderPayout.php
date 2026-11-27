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
     * Who gets the delivery confirmation code: the number that paid, as the provider reports it, or
     * the phone the customer typed at storefront checkout. Nothing the vendor can edit (the customer
     * record) counts, so without either no code is sent and the payout waits out the full period.
     */
    private function customerPhone(Payment $payment): ?string
    {
        $payer = $payment->metadata['payer'] ?? null;

        // No payer number (e.g. a card payment): the phone the customer typed at storefront checkout.
        if (! is_string($payer) || preg_match('/^\+?[\d\s-]{9,20}$/', mb_trim($payer)) !== 1) {
            $contact = $payment->order->getAttribute('customer_contact_phone');

            return is_string($contact) && preg_match('/^\+\d{10,15}$/', $contact) === 1 ? $contact : null;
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
