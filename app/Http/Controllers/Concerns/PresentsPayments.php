<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Enums\RefundStatus;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filtering and page data shared by the business payments pages and the platform-wide admin ones.
 */
trait PresentsPayments
{
    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    protected function filterPayments(Builder $query, Request $request): Builder
    {
        if (($status = PaymentAttemptStatus::tryFrom($request->string('status')->toString())) !== null) {
            $query->where('status', $status);
        }

        if (($method = PaymentMethod::tryFrom($request->string('method')->toString())) !== null) {
            $query->where('method', $method);
        }

        $refund = $request->string('refund')->toString();

        if ($refund === 'outstanding') {
            $query->refundOutstanding();
        } elseif (($refundStatus = RefundStatus::tryFrom($refund)) !== null) {
            $query->where('refund_status', $refundStatus);
        }

        if ($request->date('from') !== null) {
            $query->where('created_at', '>=', $request->date('from')->startOfDay());
        }

        if ($request->date('to') !== null) {
            $query->where('created_at', '<=', $request->date('to')->endOfDay());
        }

        $search = $request->string('search')->trim()->toString();

        if ($search !== '') {
            $number = mb_ltrim($search, '#');
            $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

            $query->where(fn (Builder $query): Builder => $query
                ->where('reference', $like, "%{$search}%")
                ->orWhere('provider_transaction_id', $search)
                ->when(ctype_digit($number), fn (Builder $query): Builder => $query
                    ->orWhereHas('order', fn (Builder $order): Builder => $order->where('order_number', (int) $number))));
        }

        return $query->with('order:id,business_id,customer_id,order_number', 'order.customer:id,name,phone')->latest();
    }

    /**
     * @return array<string, list<array{value: string, label: string}>>
     */
    protected function paymentFilterOptions(): array
    {
        return [
            'statusOptions' => array_map(fn (PaymentAttemptStatus $status): array => ['value' => $status->value, 'label' => $status->label()], PaymentAttemptStatus::cases()),
            'methodOptions' => PaymentMethod::channelOptions(),
            'refundOptions' => [['value' => 'outstanding', 'label' => __('Refund needed')], ...RefundStatus::options()],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function paymentDetail(Payment $payment, ?User $viewer, bool $withRawData = false): array
    {
        $payment->loadMissing(['order.customer:id,name,phone', 'transactions', 'refundRequester:id,name']);

        return [
            ...$payment->toListItem(),
            'provider' => $payment->provider,
            'provider_transaction_id' => $payment->provider_transaction_id,
            'order_total' => $payment->order?->total,
            'charge' => $payment->chargeDetails(),
            'refund' => [
                'reason' => $payment->metadata['refund_reason'] ?? null,
                'requested_by' => $payment->refundRequester?->name,
                'requested_at' => $payment->refund_requested_at?->toIso8601String(),
                'refunded_at' => $payment->refunded_at?->toIso8601String(),
                'reference' => $payment->provider_refund_id,
                'can_refund' => $payment->canBeRefunded() && $viewer?->can('markRefunded', $payment) === true,
            ],
            'metadata' => $withRawData ? $payment->metadata : null,
            'timeline' => $payment->transactions
                ->map(fn (PaymentTransaction $transaction): array => $transaction->toTimelineItem($withRawData))
                ->values(),
        ];
    }
}
