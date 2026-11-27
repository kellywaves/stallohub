<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderPayoutStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\OrderPayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A super-admin checked the provider's dashboard and the stuck transfer never went out, so the
 * payout can be retried. The old reference is kept (nextAttempt on retry), so if it does pay after
 * all, that is caught as a double payout.
 */
final readonly class MarkOrderPayoutNotSent
{
    /**
     * @throws InvalidOrderTransition when the payout is not being sent.
     */
    public function handle(OrderPayout $payout, User $admin): OrderPayout
    {
        return DB::transaction(function () use ($payout, $admin): OrderPayout {
            $payout = OrderPayout::query()->lockForUpdate()->findOrFail($payout->id);

            if ($payout->status !== OrderPayoutStatus::Releasing) {
                throw new InvalidOrderTransition(__('Only payouts being sent can be marked as not sent.'));
            }

            $payout->update(['status' => OrderPayoutStatus::Failed, 'failure_reason' => 'not_sent', 'resolved_by' => $admin->id, 'resolved_at' => now()]);

            return $payout;
        });
    }
}
