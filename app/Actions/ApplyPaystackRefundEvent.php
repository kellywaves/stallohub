<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RefundStatus;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Records a refund.* webhook on the payment it belongs to. Webhooks can arrive late, twice or out
 * of order, so a refund only ever moves forward (a late "pending" never undoes "processed").
 */
final readonly class ApplyPaystackRefundEvent
{
    /**
     * @param  array<string, mixed>  $data  Paystack's refund data (status, transaction_reference, amount…).
     */
    public function handle(string $event, array $data): ?Payment
    {
        $reference = isset($data['transaction_reference']) ? (string) $data['transaction_reference'] : null;

        return DB::transaction(function () use ($event, $data, $reference): ?Payment {
            $payment = $reference === null
                ? null
                : Payment::query()->where('reference', $reference)->lockForUpdate()->first();

            $log = PaymentTransaction::query()->create([
                'payment_id' => $payment?->id,
                'event' => $event,
                'reference' => $reference,
                'payload' => $data,
            ]);

            $status = RefundStatus::tryFrom(mb_substr($event, mb_strlen('refund.')));

            if ($payment === null || $status === null) {
                return $payment;
            }

            if (self::progress($status) >= self::progress($payment->refund_status)) {
                $payment->update([
                    'refund_status' => $status,
                    'refunded_at' => $status === RefundStatus::Processed ? now() : $payment->refunded_at,
                ]);
            }

            $log->update(['processed_at' => now()]);

            return $payment;
        });
    }

    private static function progress(?RefundStatus $status): int
    {
        return match ($status) {
            null => 0,
            RefundStatus::Pending => 1,
            RefundStatus::Processing, RefundStatus::NeedsAttention => 2,
            RefundStatus::Failed, RefundStatus::Processed => 3,
        };
    }
}
