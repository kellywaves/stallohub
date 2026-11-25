<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Applies what Moolre says about a payment, from the webhook or from a status check. Both can
 * arrive for the same payment, in any order, more than once: only the first success counts, and
 * a webhook event already seen (same event id) is ignored.
 *
 * Money that arrives for an order that can no longer take it (already closed or paid, or the total
 * changed after checkout started) is kept as a successful payment flagged for refund, never lost.
 */
final readonly class ConfirmOnlinePayment
{
    use CalculatesMoney;

    public function __construct(private MarkOrderPaid $markPaid)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $data  Moolre's payment data: txstatus (0 pending, 1 success, 2 failed), amount, transactionid.
     */
    public function handle(string $reference, array $data, string $event, ?string $eventId = null): ?Payment
    {
        // Moolre still sends a deprecated callback "secret"; it is never stored.
        unset($data['secret']);

        if ($eventId !== null && PaymentTransaction::query()->where('provider_event_id', $eventId)->exists()) {
            return null;
        }

        // A status check (no event id) that only says "still pending" changes nothing: not worth a log row.
        if ($eventId === null && (int) ($data['txstatus'] ?? 0) === 0) {
            return Payment::query()->where('reference', $reference)->first();
        }

        try {
            return DB::transaction(function () use ($reference, $data, $event, $eventId): ?Payment {
                $payment = Payment::query()->with('order.business')->where('reference', $reference)->lockForUpdate()->first();

                $log = PaymentTransaction::query()->create([
                    'payment_id' => $payment?->id,
                    'event' => $event,
                    'reference' => $reference,
                    'provider_event_id' => $eventId,
                    'payload' => $data,
                ]);

                if ($payment === null) {
                    Log::warning('Moolre sent a payment we have no record of.', ['reference' => $reference, 'event' => $event]);

                    return null;
                }

                $this->apply($payment, $data);

                $log->update(['processed_at' => now()]);

                return $payment;
            });
        } catch (UniqueConstraintViolationException) {
            // The same event is being handled by a concurrent delivery.
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function apply(Payment $payment, array $data): void
    {
        if ($payment->status === PaymentAttemptStatus::Success) {
            return;
        }

        $txstatus = (int) ($data['txstatus'] ?? 0);

        if ($txstatus === 2) {
            $payment->update(['status' => PaymentAttemptStatus::Failed]);

            return;
        }

        if ($txstatus !== 1) {
            return;
        }

        $paidMinor = isset($data['amount']) && is_numeric($data['amount']) ? (int) round((float) $data['amount'] * 100) : -1;
        $isPaymentRequest = isset($payment->metadata['payment_request']);

        $payment->update([
            'status' => PaymentAttemptStatus::Success,
            'paid_at' => now(),
            'provider_transaction_id' => isset($data['transactionid']) ? (string) $data['transactionid'] : null,
            'method' => $isPaymentRequest ? PaymentMethod::MobileMoney : null,
            'metadata' => [
                ...($payment->metadata ?? []),
                'paid_amount' => $data['amount'] ?? null,
                'payer' => $data['payer'] ?? null,
            ],
        ]);

        $order = $payment->order;

        if ($paidMinor !== self::toMinor($payment->amount) || $order->total !== $payment->amount) {
            $this->flagForRefund($payment, __('The amount paid does not match the order total.'));

            return;
        }

        try {
            if ($isPaymentRequest) {
                $order->update(['payment_method' => PaymentMethod::MobileMoney]);
            }

            $this->markPaid->handle($order);
        } catch (InvalidOrderTransition $exception) {
            $this->flagForRefund($payment, $exception->getMessage());
        }
    }

    private function flagForRefund(Payment $payment, string $reason): void
    {
        $payment->update([
            'requires_refund' => true,
            'metadata' => [...($payment->metadata ?? []), 'refund_reason' => $reason],
        ]);

        Log::warning('Online payment received but could not be applied to its order; refund needed.', [
            'reference' => $payment->reference,
            'reason' => $reason,
        ]);
    }
}
