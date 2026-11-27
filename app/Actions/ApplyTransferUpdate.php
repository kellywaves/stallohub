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
                $payout = OrderPayout::query()->where('transfer_reference', $transferReference)->lockForUpdate()->first();
                $earlierAttempt = $payout === null;
                $payout ??= OrderPayout::query()->whereJsonContains('previous_transfer_references', $transferReference)->lockForUpdate()->first();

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

                if ($earlierAttempt) {
                    return [$payout, $this->applyEarlierAttempt($payout, $result, $reversed, $transferReference)];
                }

                return [$payout, $this->apply($payout, $result, $reversed)];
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

    /**
     * An earlier attempt (before a retry or a manual payment) reported back. Its success means the
     * money did reach the vendor: the payout is paid, or, if a later attempt also paid, paid twice.
     *
     * @return bool Whether the payout has just become paid.
     */
    private function applyEarlierAttempt(OrderPayout $payout, TransferResult $result, bool $reversed, string $transferReference): bool
    {
        if ($reversed || $result->status !== PaymentAttemptStatus::Success) {
            return false;
        }

        if ($payout->status === OrderPayoutStatus::Paid) {
            $payout->update(['failure_reason' => 'paid_twice']);
            Log::critical('A vendor payout was sent twice: an earlier attempt succeeded after another one paid.', ['payout' => $payout->id, 'reference' => $transferReference]);

            return false;
        }

        $payout->update(['status' => OrderPayoutStatus::Paid, 'paid_at' => now(), 'failure_reason' => null, 'provider_transfer_id' => $result->providerTransferId]);

        return true;
    }

    /**
     * @return bool Whether the payout has just become paid.
     */
    private function apply(OrderPayout $payout, TransferResult $result, bool $reversed): bool
    {
        $transferId = $result->providerTransferId ?? $payout->provider_transfer_id;

        if ($reversed) {
            if (in_array($payout->status, [OrderPayoutStatus::Paid, OrderPayoutStatus::Releasing], true)) {
                $payout->update(['status' => OrderPayoutStatus::Failed, 'failure_reason' => 'reversed', 'paid_at' => null, 'provider_transfer_id' => $transferId]);
            }

            return false;
        }

        // A success delivered after this transfer's reversal is stale: the money came back.
        if ($result->status === PaymentAttemptStatus::Success && $payout->failure_reason === 'reversed') {
            return false;
        }

        if ($result->status === PaymentAttemptStatus::Success && in_array($payout->status, [OrderPayoutStatus::Releasing, OrderPayoutStatus::Failed], true)) {
            $payout->update(['status' => OrderPayoutStatus::Paid, 'paid_at' => now(), 'failure_reason' => null, 'provider_transfer_id' => $transferId]);

            return true;
        }

        if ($result->status === PaymentAttemptStatus::Failed && $payout->status === OrderPayoutStatus::Releasing) {
            $payout->update(['status' => OrderPayoutStatus::Failed, 'failure_reason' => $result->message ?? 'failed', 'provider_transfer_id' => $transferId]);

            return false;
        }

        if ($payout->status === OrderPayoutStatus::Releasing && $transferId !== $payout->provider_transfer_id) {
            $payout->update(['provider_transfer_id' => $transferId]);
        }

        return false;
    }
}
