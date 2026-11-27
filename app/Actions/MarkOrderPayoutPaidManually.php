<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Payments\TransferResult;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\OrderPayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A super-admin sent a payout by hand (a bank account, or after a transfer kept failing) and records
 * its reference. Goes through ApplyTransferUpdate, so the owners are told exactly as for a transfer.
 */
final readonly class MarkOrderPayoutPaidManually
{
    public function __construct(private ApplyTransferUpdate $applyUpdate)
    {
        //
    }

    /**
     * @throws InvalidOrderTransition when the payout has not failed.
     */
    public function handle(OrderPayout $payout, User $admin, string $reference): OrderPayout
    {
        $payout = DB::transaction(function () use ($payout, $admin): OrderPayout {
            $payout = OrderPayout::query()->lockForUpdate()->findOrFail($payout->id);

            if ($payout->status !== OrderPayoutStatus::Failed) {
                throw new InvalidOrderTransition(__('Only payouts that need attention can be marked paid by hand.'));
            }

            $attempt = $payout->attempts + 1;
            $payout->update([
                'attempts' => $attempt,
                'transfer_reference' => 'po_'.str_replace('-', '', $payout->id).'_'.$attempt,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            return $payout;
        });

        return $this->applyUpdate->handle(
            (string) $payout->transfer_reference,
            new TransferResult(PaymentAttemptStatus::Success, $reference, 'paid by hand'),
            'transfer.manual',
            payload: ['recorded_by' => $admin->id, 'reference' => $reference],
        ) ?? $payout->refresh();
    }
}
