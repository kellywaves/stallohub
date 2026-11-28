<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Concerns\CalculatesMoney;
use App\Enums\DashboardRange;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Models\Business;
use App\Models\Payment;

/**
 * The owner's view of online money for the dashboard: what customers paid online in the range,
 * and what can be requested as a payout now (all time, after commission and payout requests).
 */
final readonly class BusinessPayoutSummary
{
    use CalculatesMoney;

    /**
     * @return array{
     *     online_payments_volume: string,
     *     commission: string,
     *     held_amount: string,
     *     disputed_amount: string,
     *     paid_amount: string,
     *     failed_count: int,
     *     successful_payments_count: int,
     *     outstanding_refunds_count: int,
     *     outstanding_refunds_amount: string,
     *     payout_account: string|null,
     *     payout_bank: string|null,
     *     payout_method: string|null,
     *     has_payout_configured: bool,
     * }
     */
    public function handle(Business $business, DashboardRange $range): array
    {
        $payments = $business->payments()
            ->where('status', PaymentAttemptStatus::Success)
            ->whereIn('provider', PaymentProvider::cases())
            ->where('requires_refund', false)
            ->whereBetween('paid_at', [$range->start(), $range->end()])
            ->get(['amount']);

        $volumeMinor = $payments->sum(fn (Payment $payment): int => self::toMinor($payment->amount));
        $percent = (float) config('services.payouts.commission_percent');
        $sumNet = fn ($query): int => $query->pluck('net')->sum(fn (string $net): int => self::toMinor($net));

        $outstandingRefunds = $business->payments()->refundOutstanding()->get(['amount', 'metadata']);

        return [
            'online_payments_volume' => self::fromMinor($volumeMinor),
            'commission' => self::fromMinor((int) round($volumeMinor * $percent / 100)),
            // Money waiting for the customer's confirmation (or being sent), reported orders, and payouts sent in the period.
            'held_amount' => self::fromMinor($sumNet($business->orderPayouts()->whereIn('status', [OrderPayoutStatus::Held, OrderPayoutStatus::Releasing]))),
            'disputed_amount' => self::fromMinor($sumNet($business->orderPayouts()->where('status', OrderPayoutStatus::Disputed))),
            'paid_amount' => self::fromMinor($sumNet($business->orderPayouts()->where('status', OrderPayoutStatus::Paid)->whereBetween('paid_at', [$range->start(), $range->end()]))),
            'failed_count' => $business->orderPayouts()->where('status', OrderPayoutStatus::Failed)->count(),
            'successful_payments_count' => $payments->count(),
            'outstanding_refunds_count' => $outstandingRefunds->count(),
            'outstanding_refunds_amount' => self::fromMinor($outstandingRefunds->sum(fn (Payment $payment): int => self::toMinor($payment->refundAmount()))),
            'payout_account' => $business->maskedPayoutAccount(),
            'payout_bank' => $business->payout_bank_name,
            'payout_method' => $business->payout_method?->label(),
            'has_payout_configured' => filled($business->payout_account_number),
        ];
    }
}
