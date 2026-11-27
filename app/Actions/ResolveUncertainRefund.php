<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderPayoutStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\OrderPayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A refund Paystack never confirmed (it timed out or errored): a super-admin checked the Paystack
 * dashboard and records whether it went through. If it did, the refund is recorded; if not, the
 * dispute reopens so they can decide again.
 */
final readonly class ResolveUncertainRefund
{
    public function __construct(private MarkPaymentRefunded $markRefunded)
    {
        //
    }

    /**
     * @throws InvalidOrderTransition when there is no unconfirmed refund.
     * @throws ValidationException when a completed refund has no reference.
     */
    public function handle(OrderPayout $payout, User $admin, bool $refunded, ?string $reference): OrderPayout
    {
        return DB::transaction(function () use ($payout, $admin, $refunded, $reference): OrderPayout {
            $payout = OrderPayout::query()->with('payment')->lockForUpdate()->findOrFail($payout->id);

            if ($payout->status !== OrderPayoutStatus::Refunded || $payout->resolution !== 'refunding') {
                throw new InvalidOrderTransition(__('This payout has no unconfirmed refund.'));
            }

            if (! $refunded) {
                $payout->update(['status' => OrderPayoutStatus::Disputed, 'resolution' => null, 'resolved_by' => null, 'resolved_at' => null]);

                return $payout;
            }

            if (blank($reference)) {
                throw ValidationException::withMessages(['reference' => __('Enter the refund reference from the Paystack dashboard.')]);
            }

            $payout->payment->update(['requires_refund' => true, 'metadata' => [...($payout->payment->metadata ?? []), 'refund_reason' => 'customer reported the order as not received']]);
            $this->markRefunded->handle($payout->payment, $admin, (string) $reference);
            $payout->update(['resolution' => 'refunded', 'resolved_by' => $admin->id, 'resolved_at' => now()]);

            return $payout;
        });
    }
}
