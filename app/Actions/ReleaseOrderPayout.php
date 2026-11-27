<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Payments\TransferResult;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\PaymentProviderException;
use App\Models\OrderPayout;
use App\Models\User;
use App\Notifications\OrderPayoutPaid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The only place money is sent to a vendor. The payout is claimed under a row lock (held,
 * disputed or failed → releasing) with a fresh transfer reference, so a double tap, the
 * scheduled job and an admin can never send it twice; the transfer itself runs after the claim
 * commits, through the provider that collected the payment.
 */
final readonly class ReleaseOrderPayout
{
    public function __construct(private ListBusinessOwners $owners)
    {
        //
    }

    /**
     * @param  User|null  $releasedBy  The super-admin who released it, when it was not the customer or the schedule.
     */
    public function handle(OrderPayout $payout, ?User $releasedBy = null): OrderPayout
    {
        $claimed = DB::transaction(function () use ($payout, $releasedBy): ?OrderPayout {
            $payout = OrderPayout::query()->lockForUpdate()->findOrFail($payout->id);

            if (! $payout->status->canBeReleased()) {
                return null;
            }

            $attempt = $payout->attempts + 1;

            $payout->update([
                'status' => OrderPayoutStatus::Releasing,
                'attempts' => $attempt,
                'transfer_reference' => 'po_'.str_replace('-', '', $payout->id).'_'.$attempt,
                'released_at' => now(),
                'failure_reason' => null,
                ...($releasedBy !== null && $payout->status === OrderPayoutStatus::Disputed
                    ? ['resolved_by' => $releasedBy->id, 'resolved_at' => now(), 'resolution' => 'released']
                    : []),
            ]);

            return $payout;
        });

        if ($claimed === null) {
            return $payout->refresh();
        }

        try {
            $result = $claimed->provider->gateway()->sendTransfer($claimed);
        } catch (PaymentProviderException $exception) {
            $result = TransferResult::failed($exception->getMessage());
        }

        return $this->apply($claimed, $result);
    }

    private function apply(OrderPayout $payout, TransferResult $result): OrderPayout
    {
        match ($result->status) {
            PaymentAttemptStatus::Success => $payout->update(['status' => OrderPayoutStatus::Paid, 'paid_at' => now(), 'provider_transfer_id' => $result->providerTransferId]),
            PaymentAttemptStatus::Failed => $payout->update(['status' => OrderPayoutStatus::Failed, 'failure_reason' => $result->message, 'provider_transfer_id' => $result->providerTransferId]),
            default => $payout->update(['provider_transfer_id' => $result->providerTransferId]),
        };

        if ($payout->status === OrderPayoutStatus::Paid) {
            Notification::send($this->owners->handle($payout->business), new OrderPayoutPaid($payout));
        }

        return $payout;
    }
}
