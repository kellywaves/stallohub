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
     * A payout account can only be registered where Paystack is set up; elsewhere (such as local
     * development) the step can be skipped.
     */
    public static function paymentRequired(): bool
    {
        return filled(config('services.paystack.secret_key'));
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

        $payment = ! $paymentRequired || filled($business->paystack_subaccount_code);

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
