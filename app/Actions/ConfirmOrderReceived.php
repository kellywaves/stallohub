<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderPayoutStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\OrderPayout;
use Illuminate\Support\Facades\DB;

/**
 * The customer says the delivered order arrived, so the vendor can be paid now.
 */
final readonly class ConfirmOrderReceived
{
    /**
     * @throws InvalidOrderTransition when there is nothing waiting for the customer's confirmation.
     */
    public function handle(Order $order): OrderPayout
    {
        return DB::transaction(function () use ($order): OrderPayout {
            $payout = $order->payout()->lockForUpdate()->first();

            if ($payout === null || $payout->status !== OrderPayoutStatus::Held || $payout->delivered_at === null || $payout->confirmed_at !== null) {
                throw new InvalidOrderTransition(__('There is nothing to confirm for this order right now.'));
            }

            $payout->update(['confirmed_at' => now()]);

            return $payout;
        });
    }
}
