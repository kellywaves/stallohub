<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Moolre\CheckMoolrePayment;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\MoolreException;
use App\Models\Order;
use App\Models\Payment;

/**
 * Payment requests whose approval window has passed without a webhook: ask Moolre what happened
 * and apply it. One Moolre still has no final answer for is left behind (abandoned); a late
 * success from the webhook is still applied, because confirmation finds payments by reference.
 */
final readonly class SettleExpiredPaymentRequests
{
    public function __construct(
        private CheckMoolrePayment $check,
        private ConfirmOnlinePayment $confirm,
    ) {
        //
    }

    public function handle(Order $order): void
    {
        $expired = $order->payments()
            ->where('status', PaymentAttemptStatus::Pending)
            ->whereNotNull('metadata->payment_request')
            ->where('created_at', '<=', now()->subSeconds(RequestOrderPayment::APPROVAL_WINDOW_SECONDS))
            ->get();

        foreach ($expired as $payment) {
            try {
                $this->confirm->handle($payment->reference, $this->check->handle($payment->reference)['raw'], 'request.check');
            } catch (MoolreException) {
                continue;
            }

            Payment::query()
                ->whereKey($payment->id)
                ->where('status', PaymentAttemptStatus::Pending)
                ->update(['status' => PaymentAttemptStatus::Abandoned]);
        }
    }
}
