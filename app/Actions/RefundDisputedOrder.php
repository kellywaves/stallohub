<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Paystack\RefundPaystackPayment;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentProvider;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\PaystackException;
use App\Models\OrderPayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A super-admin sides with the customer on a missing order: the payment is refunded and the vendor
 * is not paid. Paystack refunds through its API; Moolre has none, so the admin sends the money back
 * by hand and gives its reference.
 */
final readonly class RefundDisputedOrder
{
    public function __construct(
        private RefundPaystackPayment $refundPaystack,
        private MarkPaymentRefunded $markRefunded,
    ) {
        //
    }

    /**
     * @throws InvalidOrderTransition when the payout is not disputed.
     * @throws ValidationException when a Moolre refund has no reference, or Paystack refuses the refund.
     */
    public function handle(OrderPayout $payout, User $admin, ?string $manualReference): OrderPayout
    {
        return DB::transaction(function () use ($payout, $admin, $manualReference): OrderPayout {
            $payout = OrderPayout::query()->with('payment')->lockForUpdate()->findOrFail($payout->id);

            if ($payout->status !== OrderPayoutStatus::Disputed) {
                throw new InvalidOrderTransition(__('Only payouts a customer reported can be refunded here.'));
            }

            if ($payout->provider === PaymentProvider::Moolre && blank($manualReference)) {
                throw ValidationException::withMessages(['reference' => __('Send the refund from the Moolre wallet first, then enter its reference.')]);
            }

            try {
                $reference = $payout->provider === PaymentProvider::Paystack
                    ? $this->refundPaystack->handle($payout->payment)
                    : (string) $manualReference;
            } catch (PaystackException $exception) {
                throw ValidationException::withMessages(['reference' => $exception->getMessage()]);
            }

            $payout->payment->update(['requires_refund' => true, 'metadata' => [...($payout->payment->metadata ?? []), 'refund_reason' => 'customer reported the order as not received']]);
            $this->markRefunded->handle($payout->payment, $admin, $reference);

            $payout->update([
                'status' => OrderPayoutStatus::Refunded,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
                'resolution' => 'refunded',
            ]);

            return $payout;
        });
    }
}
