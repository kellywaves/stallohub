<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\BusinessPayoutBalance;
use App\Enums\DashboardRange;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PayoutRequestStatus;
use App\Models\Business;
use App\Models\Payment;

/**
 * The owner's view of online money for the dashboard: what customers paid online in the range,
 * and what can be requested as a payout now (all time, after commission and payout requests).
 */
final readonly class BusinessPayoutSummary
{
    public function __construct(private BusinessPayoutBalance $balance)
    {
        //
    }

    /**
     * @return array{
     *     online_payments_volume: string,
     *     commission: string,
     *     available_balance: string,
     *     pending_payout_amount: string,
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
            ->where('provider', Payment::PROVIDER_MOOLRE)
            ->where('requires_refund', false)
            ->whereBetween('paid_at', [$range->start(), $range->end()])
            ->get(['amount']);

        $volume = (float) $payments->sum(fn (Payment $payment): float => (float) $payment->amount);
        $percent = (float) config('services.payouts.commission_percent');
        $balance = $this->balance->handle($business);

        $pendingPayouts = (float) $business->payoutRequests()
            ->where('status', PayoutRequestStatus::Pending)
            ->sum('amount');

        $outstandingRefunds = $business->payments()->refundOutstanding()->get(['amount', 'metadata']);

        return [
            'online_payments_volume' => number_format($volume, 2, '.', ''),
            'commission' => number_format(round($volume * $percent / 100, 2), 2, '.', ''),
            'available_balance' => $balance['available'],
            'pending_payout_amount' => number_format($pendingPayouts, 2, '.', ''),
            'successful_payments_count' => $payments->count(),
            'outstanding_refunds_count' => $outstandingRefunds->count(),
            'outstanding_refunds_amount' => number_format((float) $outstandingRefunds->sum(fn (Payment $payment): float => (float) $payment->refundAmount()), 2, '.', ''),
            'payout_account' => $business->maskedPayoutAccount(),
            'payout_bank' => $business->payout_bank_name,
            'payout_method' => $business->payout_method?->label(),
            'has_payout_configured' => filled($business->payout_account_number),
        ];
    }
}
