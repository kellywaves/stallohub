<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\DashboardRange;
use App\Enums\PaymentAttemptStatus;
use App\Models\Payment;
use App\Models\PaymentTransaction;

final readonly class PlatformPaymentHealth
{
    /**
     * @return array{
     *     total_attempts: int,
     *     successful_attempts: int,
     *     failed_attempts: int,
     *     abandoned_attempts: int,
     *     success_rate: float,
     *     failed_transactions_count: int,
     *     outstanding_refunds_count: int,
     *     outstanding_refunds_amount: string,
     * }
     */
    public function handle(DashboardRange $range): array
    {
        $payments = Payment::query()
            ->whereBetween('created_at', [$range->start(), $range->end()])
            ->get(['id', 'status', 'amount']);

        $totalAttempts = $payments->count();
        $successful = $payments->where('status', PaymentAttemptStatus::Success)->count();
        $failed = $payments->where('status', PaymentAttemptStatus::Failed)->count();
        $abandoned = $payments->where('status', PaymentAttemptStatus::Abandoned)->count();

        $successRate = $totalAttempts > 0 ? round(($successful / $totalAttempts) * 100, 1) : 0.0;

        $failedTransactions = PaymentTransaction::query()
            ->whereBetween('created_at', [$range->start(), $range->end()])
            ->where(function ($query): void {
                $query->where('payload->status', 'failed')
                    ->orWhere('payload->data->status', 'failed')
                    ->orWhereNull('payment_id');
            })
            ->count();

        $outstandingRefunds = Payment::query()
            ->where('requires_refund', true)
            ->where(function ($query): void {
                $query->whereNull('refund_status')
                    ->orWhere('refund_status', '!=', 'processed');
            })
            ->get(['amount', 'metadata']);

        $refundsAmount = (float) $outstandingRefunds->sum(fn (Payment $payment): float => (float) $payment->refundAmount());

        return [
            'total_attempts' => $totalAttempts,
            'successful_attempts' => $successful,
            'failed_attempts' => $failed,
            'abandoned_attempts' => $abandoned,
            'success_rate' => $successRate,
            'failed_transactions_count' => $failedTransactions,
            'outstanding_refunds_count' => $outstandingRefunds->count(),
            'outstanding_refunds_amount' => number_format($refundsAmount, 2, '.', ''),
        ];
    }
}
