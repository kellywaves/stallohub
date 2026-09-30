<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Applies what Paystack says about a transaction, from the webhook or from verifying after checkout.
 * Both can arrive for the same payment, in any order, more than once: only the first success counts.
 *
 * Money that arrives for an order that can no longer take it (already closed or paid, or the total
 * changed after checkout started) is kept as a successful payment flagged for refund, never lost.
 */
final readonly class ConfirmPaystackPayment
{
    use CalculatesMoney;

    public function __construct(private MarkOrderPaid $markPaid)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $data  Paystack's transaction data (status, amount in minor units, currency, channel, id).
     */
    public function handle(string $reference, array $data, string $event): ?Payment
    {
        return DB::transaction(function () use ($reference, $data, $event): ?Payment {
            $payment = Payment::query()->with('order.business')->where('reference', $reference)->lockForUpdate()->first();

            $log = PaymentTransaction::query()->create([
                'payment_id' => $payment?->id,
                'event' => $event,
                'reference' => $reference,
                'payload' => $data,
            ]);

            if ($payment === null) {
                Log::warning('Paystack sent a transaction we have no payment for.', ['reference' => $reference, 'event' => $event]);

                return null;
            }

            $this->apply($payment, $data);

            $log->update(['processed_at' => now()]);

            return $payment;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function apply(Payment $payment, array $data): void
    {
        if ($payment->status === PaymentAttemptStatus::Success) {
            return;
        }

        $status = $data['status'] ?? null;

        if ($status !== 'success') {
            if (in_array($status, ['failed', 'abandoned', 'reversed'], true)) {
                $payment->update(['status' => $status === 'abandoned' ? PaymentAttemptStatus::Abandoned : PaymentAttemptStatus::Failed]);
            }

            return;
        }

        $amountMatches = (int) ($data['amount'] ?? -1) === self::toMinor($payment->amount)
            && mb_strtoupper((string) ($data['currency'] ?? '')) === $payment->currency;

        $method = match ($data['channel'] ?? null) {
            'mobile_money' => PaymentMethod::MobileMoney,
            'card' => PaymentMethod::Card,
            'bank', 'bank_transfer' => PaymentMethod::BankTransfer,
            default => null,
        };

        $payment->update([
            'status' => PaymentAttemptStatus::Success,
            'paid_at' => now(),
            'provider_transaction_id' => isset($data['id']) ? (string) $data['id'] : null,
            'method' => $method,
            'metadata' => [
                ...($payment->metadata ?? []),
                'channel' => $data['channel'] ?? null,
                'paid_amount_minor' => $data['amount'] ?? null,
                'paid_currency' => $data['currency'] ?? null,
            ],
        ]);

        $order = $payment->order;
        $canMarkPaid = $amountMatches && $order->total === $payment->amount;

        if (! $canMarkPaid) {
            $this->flagForRefund($payment, 'The amount paid does not match the order total.');

            return;
        }

        try {
            if ($method !== null) {
                $order->update(['payment_method' => $method]);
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

        Log::warning('Paystack payment received but could not be applied to its order; refund needed.', [
            'reference' => $payment->reference,
            'reason' => $reason,
        ]);
    }
}
