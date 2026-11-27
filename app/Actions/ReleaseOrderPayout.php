<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Payments\TransferResult;
use App\Enums\OrderPayoutStatus;
use App\Exceptions\PaymentProviderException;
use App\Models\OrderPayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The only place money is sent to a vendor. The payout is claimed under a row lock (held,
 * disputed or failed → releasing) with a fresh transfer reference, so a double tap, the
 * scheduled job and an admin can never send it twice; the transfer itself runs after the claim
 * commits, through the provider that collected the payment.
 */
final readonly class ReleaseOrderPayout
{
    public function __construct(private ApplyTransferUpdate $applyUpdate)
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

            $payout->update([
                'status' => OrderPayoutStatus::Releasing,
                ...$payout->nextAttempt(),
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

        // Fees and commission took it all: nothing to send.
        if ((float) $claimed->net <= 0) {
            $claimed->update(['status' => OrderPayoutStatus::Paid, 'paid_at' => now(), 'paid_reference' => $claimed->transfer_reference, 'failure_reason' => 'nothing_to_send']);

            return $claimed;
        }

        try {
            $result = $claimed->provider->gateway()->sendTransfer($claimed);
        } catch (PaymentProviderException $exception) {
            $result = TransferResult::failed($exception->getMessage());
        }

        return $this->applyUpdate->handle((string) $claimed->transfer_reference, $result, 'transfer.api') ?? $claimed->refresh();
    }
}
