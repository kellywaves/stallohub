<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderPayoutStatus;
use App\Models\Order;
use App\Notifications\ConfirmOrderReceipt;
use Illuminate\Support\Facades\Notification as Notifier;
use Illuminate\Support\Str;

/**
 * Delivery starts the customer's window to report a missing order; once it passes the vendor is
 * paid. The customer is texted their order link with a one-time confirmation code, to the number
 * fixed when they paid (see HoldOrderPayout). Runs in the caller's transaction.
 */
final readonly class StartPayoutWaitingPeriod
{
    public function handle(Order $order): void
    {
        $payout = $order->payout()->where('status', OrderPayoutStatus::Held)->whereNull('delivered_at')->first();

        if ($payout === null) {
            return;
        }

        // Only the customer's phone gets this code; the order link alone (which the vendor has) cannot confirm.
        $code = Str::random(32);

        $payout->update([
            'delivered_at' => now(),
            'release_due_at' => now()->addDays((int) config('services.payouts.release_after_days')),
            'receipt_code_hash' => hash('sha256', $code),
        ]);

        if (filled($payout->customer_phone)) {
            Notifier::route('sms', $payout->customer_phone)->notify(new ConfirmOrderReceipt($order, $code));
        }
    }
}
