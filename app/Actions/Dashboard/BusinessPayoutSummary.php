<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Enums\PaymentAttemptStatus;
use App\Models\Business;
use App\Models\Payment;

final readonly class BusinessPayoutSummary
{
    /**
     * @return array{
     *     online_payments_volume: string,
     *     fees_estimated: string,
     *     net_volume: string,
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
            ->where('provider', Payment::PROVIDER_PAYSTACK)
            ->whereBetween('paid_at', [$range->start(), $range->end()])
            ->with('transactions')
            ->get();

        $grossVolume = 0.0;
        $totalFees = 0.0;

        foreach ($payments as $payment) {
            $amount = (float) $payment->amount;
            $grossVolume += $amount;

            $details = $payment->chargeDetails();
            if (isset($details['fees']) && is_numeric($details['fees'])) {
                $totalFees += (float) $details['fees'];
            } else {
                // Fallback estimate for standard Paystack local processing fee (1.95%)
                $totalFees += round($amount * 0.0195, 2);
            }
        }

        $netVolume = max(0.0, $grossVolume - $totalFees);

        $outstandingRefunds = $business->payments()
            ->where('requires_refund', true)
            ->where(function ($query): void {
                $query->whereNull('refund_status')
                    ->orWhere('refund_status', '!=', 'processed');
            })
            ->get(['amount']);

        $refundsAmount = (float) $outstandingRefunds->sum(fn (Payment $p): float => (float) $p->amount);

        return [
            'online_payments_volume' => number_format($grossVolume, 2, '.', ''),
            'fees_estimated' => number_format($totalFees, 2, '.', ''),
            'net_volume' => number_format($netVolume, 2, '.', ''),
            'successful_payments_count' => $payments->count(),
            'outstanding_refunds_count' => $outstandingRefunds->count(),
            'outstanding_refunds_amount' => number_format($refundsAmount, 2, '.', ''),
            'payout_account' => $business->maskedPayoutAccount(),
            'payout_bank' => $business->payout_bank_name,
            'payout_method' => $business->payout_method?->label(),
            'has_payout_configured' => filled($business->payout_account_number),
        ];
    }
}
