<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderPayoutStatus;
use App\Models\Order;
use App\Notifications\ConfirmOrderReceipt;

/**
 * Delivery starts the customer's window to report a missing order; once it passes the vendor is
 * paid. The customer is texted their order link to confirm or report. Runs in the caller's transaction.
 */
final readonly class StartPayoutWaitingPeriod
{
    public function __construct(private TextOrderCustomer $textCustomer)
    {
        //
    }

    public function handle(Order $order): void
    {
        $payout = $order->payout()->where('status', OrderPayoutStatus::Held)->whereNull('delivered_at')->first();

        if ($payout === null) {
            return;
        }

        $payout->update([
            'delivered_at' => now(),
            'release_due_at' => now()->addDays((int) config('services.payouts.release_after_days')),
        ]);

        $this->textCustomer->handle($order, new ConfirmOrderReceipt($order));
    }
}
