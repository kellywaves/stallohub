<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Moolre\CheckMoolrePayment;
use App\Actions\Payments\PaymentUpdate;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Exceptions\MoolreException;
use App\Models\Order;
use App\Models\Payment;

/**
 * Online payments no webhook has settled: ask Moolre what happened and apply it. MoMo prompts are
 * checked once their approval window passes; payment links once the customer has had time to
 * pay, until the link expires. One Moolre still has no final answer for is then left behind
 * (abandoned); a late success from the webhook is still applied, because confirmation finds
 * payments by reference.
 */
final readonly class SettleExpiredPaymentRequests
{
    /**
     * A payment link is first checked after this long, giving the webhook time to arrive.
     */
    public const int LINK_CHECK_AFTER_MINUTES = 10;

    /**
     * Links expire after 60 minutes; a little slack covers a payment made at the last moment.
     */
    public const int LINK_ABANDON_AFTER_MINUTES = 70;

    public function __construct(
        private CheckMoolrePayment $check,
        private ConfirmOnlinePayment $confirm,
    ) {
        //
    }

    public function handle(Order $order): void
    {
        $requests = $order->payments()
            ->where('status', PaymentAttemptStatus::Pending)
            ->whereNotNull('metadata->payment_request')
            ->where('created_at', '<=', now()->subSeconds(RequestOrderPayment::APPROVAL_WINDOW_SECONDS))
            ->get();

        foreach ($requests as $payment) {
            $this->settle($payment, 'request.check', abandonIfUnanswered: true);
        }

        $links = $order->payments()
            ->where('provider', PaymentProvider::Moolre)
            ->where('status', PaymentAttemptStatus::Pending)
            ->whereNull('metadata->payment_request')
            ->where('created_at', '<=', now()->subMinutes(self::LINK_CHECK_AFTER_MINUTES))
            ->get();

        foreach ($links as $payment) {
            $this->settle($payment, 'link.check', abandonIfUnanswered: $payment->created_at <= now()->subMinutes(self::LINK_ABANDON_AFTER_MINUTES));
        }
    }

    private function settle(Payment $payment, string $event, bool $abandonIfUnanswered): void
    {
        try {
            $this->confirm->handle($payment->reference, PaymentUpdate::fromMoolre($this->check->handle($payment->reference)['raw']), $event);
        } catch (MoolreException) {
            // Moolre could not answer; try again on the next run.
            return;
        }

        if ($abandonIfUnanswered) {
            Payment::query()
                ->whereKey($payment->id)
                ->where('status', PaymentAttemptStatus::Pending)
                ->update(['status' => PaymentAttemptStatus::Abandoned]);
        }
    }
}
