<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Payments\TransferResult;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentAttemptStatus;
use App\Models\OrderPayout;
use App\Models\PaymentTransaction;
use App\Notifications\OrderPayoutPaid;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * Applies what a provider says about a payout transfer, from its API answer or a webhook, in any
 * order and more than once. Only the current attempt's reference counts; a success is applied once
 * (owners are told once); a reversal after success puts the payout back for an admin.
 */
final readonly class ApplyTransferUpdate
{
    public function __construct(private ListBusinessOwners $owners)
    {
        //
    }

    /**
     * @param  array<string, mixed>|null  $payload  The webhook data to log (already stripped of personal details); null for an API answer.
     */
    public function handle(string $transferReference, TransferResult $result, string $event, ?string $eventId = null, ?array $payload = null, bool $reversed = false): ?OrderPayout
    {
        try {
            [$payout, $becamePaid] = DB::transaction(function () use ($transferReference, $result, $event, $eventId, $payload, $reversed): array {
                $payout = OrderPayout::query()->where('transfer_reference', $transferReference)->lockForUpdate()->first()
                    ?? OrderPayout::query()->whereJsonContains('previous_transfer_references', $transferReference)->lockForUpdate()->first();

                if ($payload !== null) {
                    PaymentTransaction::query()->create([
                        'payment_id' => $payout?->payment_id,
                        'event' => $event,
                        'reference' => $transferReference,
                        'provider_event_id' => $eventId,
                        'payload' => $payload,
                        'processed_at' => $payout === null ? null : now(),
                    ]);
                }

                if ($payout === null) {
                    Log::warning('A provider sent a transfer update for no current payout attempt.', ['reference' => $transferReference, 'event' => $event]);

                    return [null, false];
                }

                return [$payout, $this->apply($payout, $result, $reversed, $transferReference)];
            });
        } catch (UniqueConstraintViolationException) {
            // The same webhook event is being handled by a concurrent delivery.
            return null;
        }

        if ($becamePaid) {
            Notification::send($this->owners->handle($payout->business), new OrderPayoutPaid($payout));
        }

        return $payout;
    }

    private static function wasReversed(string $reference): bool
    {
        return PaymentTransaction::query()
            ->where('reference', $reference)
            ->whereIn('event', ['transfer.reversed', 'payout.reversed'])
            ->exists();
    }

    /**
     * One transfer attempt (the current one, or an earlier one before a retry or a manual payment)
     * reported back. The reference that paid is remembered, so a second success is caught as a
     * double payout and a reversal of the paying attempt reopens the payout for an admin.
     *
     * @return bool Whether the payout has just become paid.
     */
    private function apply(OrderPayout $payout, TransferResult $result, bool $reversed, string $reference): bool
    {
        $isCurrent = $reference === $payout->transfer_reference;
        // Rows written before paid_reference existed paid through their current reference.
        $paidReference = $payout->paid_reference ?? ($payout->status === OrderPayoutStatus::Paid ? $payout->transfer_reference : null);
        $transferId = $result->providerTransferId ?? $payout->provider_transfer_id;

        if ($reversed) {
            $reversesPayment = $payout->status === OrderPayoutStatus::Paid && $reference === $paidReference;
            $reversesSending = $payout->status === OrderPayoutStatus::Releasing && $isCurrent;

            if ($reversesPayment || $reversesSending) {
                $payout->update(['status' => OrderPayoutStatus::Failed, 'failure_reason' => 'reversed', 'paid_at' => null, 'paid_reference' => null]);
            }

            return false;
        }

        if ($result->status === PaymentAttemptStatus::Failed) {
            if ($isCurrent && $payout->status === OrderPayoutStatus::Releasing) {
                $payout->update(['status' => OrderPayoutStatus::Failed, 'failure_reason' => $result->message ?? 'failed', 'provider_transfer_id' => $transferId]);
            }

            return false;
        }

        if ($result->status !== PaymentAttemptStatus::Success) {
            if ($isCurrent && $payout->status === OrderPayoutStatus::Releasing && $transferId !== $payout->provider_transfer_id) {
                $payout->update(['provider_transfer_id' => $transferId]);
            }

            return false;
        }

        if ($payout->status === OrderPayoutStatus::Paid) {
            if ($reference !== $paidReference) {
                $this->flag($payout, 'paid_twice', 'A vendor payout was sent twice: two transfer attempts both succeeded.', $reference);
            }

            return false;
        }

        // A success delivered after that transfer was reversed (this attempt or an earlier one) is
        // stale: the money came back. Reversals are in the payment log before they are applied.
        if (self::wasReversed($reference)) {
            return false;
        }

        if (! in_array($payout->status, [OrderPayoutStatus::Releasing, OrderPayoutStatus::Failed], true)) {
            $this->flag($payout, 'paid_after_refund', 'A vendor transfer succeeded for a payout that was refunded or never released.', $reference);

            return false;
        }

        $payout->update([
            'status' => OrderPayoutStatus::Paid,
            'paid_at' => now(),
            'paid_reference' => $reference,
            'failure_reason' => null,
            'provider_transfer_id' => $isCurrent ? $transferId : ($result->providerTransferId ?? $payout->provider_transfer_id),
        ]);

        return true;
    }

    private function flag(OrderPayout $payout, string $reason, string $message, string $reference): void
    {
        $payout->update(['failure_reason' => $reason]);
        Log::critical($message, ['payout' => $payout->id, 'reference' => $reference]);
    }
}
