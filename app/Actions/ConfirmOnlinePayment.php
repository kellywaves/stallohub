<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Payments\PaymentUpdate;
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
 * Applies what the provider says about a payment, from the webhook or from a status check. Both can
 * arrive for the same payment, in any order, more than once: only the first success counts, and
 * a webhook event already seen (same event id) is ignored.
 *
 * Money that arrives for an order that can no longer take it (already closed or paid, or the total
 * changed after checkout started) is kept as a successful payment flagged for refund, never lost.
 */
final readonly class ConfirmOnlinePayment
{
    use CalculatesMoney;

    public function __construct(
        private MarkOrderPaid $markPaid,
        private HoldOrderPayout $holdPayout,
    ) {
        //
    }

    /**
     * @param  PaymentUpdate  $update  What the provider says, from its webhook or a status check.
     */
    public function handle(string $reference, PaymentUpdate $update, string $event, ?string $eventId = null): ?Payment
    {
        // Moolre still sends a deprecated callback "secret"; it is never stored.
        $data = $update->payload;
        unset($data['secret']);

        if ($eventId !== null && PaymentTransaction::query()->where('provider_event_id', $eventId)->exists()) {
            return null;
        }

        // A status check (no event id) that only says "still pending" changes nothing: not worth a log row.
        if ($eventId === null && $update->status === PaymentAttemptStatus::Pending) {
            return Payment::query()->where('reference', $reference)->first();
        }

        try {
            return DB::transaction(function () use ($reference, $update, $data, $event, $eventId): ?Payment {
                $payment = Payment::query()->with('order.business')->where('reference', $reference)->lockForUpdate()->first();

                $log = PaymentTransaction::query()->create([
                    'payment_id' => $payment?->id,
                    'event' => $event,
                    'reference' => $reference,
                    'provider_event_id' => $eventId,
                    'payload' => $data,
                ]);

                if ($payment === null) {
                    Log::warning('A provider sent a payment we have no record of.', ['provider' => $update->provider->value, 'reference' => $reference, 'event' => $event]);

                    return null;
                }

                // Only the provider that started the payment can settle it.
                if ($payment->provider !== $update->provider) {
                    Log::warning('A provider sent an update for a payment started with another provider.', ['provider' => $update->provider->value, 'reference' => $reference, 'event' => $event]);

                    return $payment;
                }

                $this->apply($payment, $update);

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
    private function apply(Payment $payment, PaymentUpdate $update): void
    {
        if ($payment->status === PaymentAttemptStatus::Success) {
            return;
        }

        if ($update->status === PaymentAttemptStatus::Failed) {
            $payment->update(['status' => PaymentAttemptStatus::Failed]);

            return;
        }

        if ($update->status !== PaymentAttemptStatus::Success) {
            return;
        }

        $paidMinor = is_numeric($update->amount) ? (int) round((float) $update->amount * 100) : -1;
        $isPaymentRequest = isset($payment->metadata['payment_request']);

        $payment->update([
            'status' => PaymentAttemptStatus::Success,
            'paid_at' => now(),
            'provider_transaction_id' => $update->transactionId,
            'method' => $isPaymentRequest ? PaymentMethod::MobileMoney : null,
            'metadata' => [
                ...($payment->metadata ?? []),
                'paid_amount' => $update->amount,
                'payer' => $update->payer,
            ],
        ]);

        $order = $payment->order;

        if ($update->currency !== null && $update->currency !== $payment->currency) {
            $this->flagForRefund($payment, __('The payment was made in a different currency from the order.'));

            return;
        }

        if ($paidMinor !== self::toMinor($payment->amount) || $order->total !== $payment->amount) {
            $this->flagForRefund($payment, __('The amount paid does not match the order total.'));

            return;
        }

        try {
            if ($isPaymentRequest) {
                $order->update(['payment_method' => PaymentMethod::MobileMoney]);
            }

            $this->markPaid->handle($order);
            $this->holdPayout->handle($payment);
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
