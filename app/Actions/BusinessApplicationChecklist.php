<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;

/**
 * What a business application still needs before it can be submitted for review.
 */
final readonly class BusinessApplicationChecklist
{
    /**
     * Payout details are needed only while online payments are switched on; otherwise customers
     * pay on delivery and the step can be skipped.
     */
    public static function paymentRequired(): bool
    {
        return Business::onlinePaymentsEnabled();
    }

    /**
     * @return array{details: bool, store: bool, payment: bool, payment_required: bool, product_count: int, complete: bool}
     */
    public function handle(Business $business): array
    {
        $productCount = $business->products()->active()->count();
        $paymentRequired = self::paymentRequired();

        $details = filled($business->email)
            && filled($business->phone)
            && filled($business->address)
            && $business->latitude !== null
            && $business->longitude !== null
            && filled($business->currency);

        $store = filled($business->description) && $productCount > 0;

        $payment = ! $paymentRequired || filled($business->payout_account_number);

        return [
            'details' => $details,
            'store' => $store,
            'payment' => $payment,
            'payment_required' => $paymentRequired,
            'product_count' => $productCount,
            'complete' => $details && $store && $payment,
        ];
    }
}
