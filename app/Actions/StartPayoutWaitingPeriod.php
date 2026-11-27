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

        // The confirmation code goes only to the number that paid (fixed at payment): the order link
        // and the customer record are both known to or editable by the vendor.
        $code = filled($payout->customer_phone) ? Str::random(32) : null;

        $payout->update([
            'delivered_at' => now(),
            'release_due_at' => now()->addDays((int) config('services.payouts.release_after_days')),
            'receipt_code_hash' => $code === null ? null : hash('sha256', $code),
        ]);

        $notification = new ConfirmOrderReceipt($order, $code);

        if ($code !== null) {
            Notifier::route('sms', $payout->customer_phone)->notify($notification);

            return;
        }

        // No payer number: still tell the customer how to report a missing order, without a code,
        // preferring the phone typed at storefront checkout over the editable customer record.
        $contact = $order->getAttribute('customer_contact_phone');

        if (is_string($contact) && $contact !== '') {
            Notifier::route('sms', $contact)->notify($notification);

            return;
        }

        $this->textCustomer->handle($order, $notification);
    }
}
