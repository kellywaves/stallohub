<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderPayoutStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\OrderPayout;
use Illuminate\Support\Facades\DB;

/**
 * The customer says the delivered order arrived, so the vendor can be paid now. Only the code
 * texted to the customer on delivery counts: the order link is also known to the vendor.
 */
final readonly class ConfirmOrderReceived
{
    public function __construct(private ReleaseOrderPayout $release)
    {
        //
    }

    /**
     * @throws InvalidOrderTransition when there is nothing waiting for the customer's confirmation.
     */
    public function handle(Order $order, ?string $code): OrderPayout
    {
        $payout = DB::transaction(function () use ($order, $code): OrderPayout {
            $payout = $order->payout()->lockForUpdate()->first();

            if ($payout === null || $payout->status !== OrderPayoutStatus::Held || $payout->delivered_at === null || $payout->confirmed_at !== null || ! $payout->matchesReceiptCode($code)) {
                throw new InvalidOrderTransition(__('There is nothing to confirm for this order right now.'));
            }

            $payout->update(['confirmed_at' => now()]);

            return $payout;
        });

        return $this->release->handle($payout);
    }
}
