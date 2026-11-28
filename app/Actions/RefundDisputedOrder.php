<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Paystack\RefundPaystackPayment;
use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Enums\RefundStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\PaystackException;
use App\Models\OrderPayout;
use App\Models\Payment;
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
    /**
     * Marks a refund that has been claimed but not yet recorded.
     */
    private const string REFUNDING = 'refunding';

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
        // 1. Claim it: every check that can fail runs first, and the payout leaves the releasable
        //    states before any money moves, so "Pay vendor" can never follow a refund.
        $payout = DB::transaction(function () use ($payout, $admin, $manualReference): OrderPayout {
            $payout = OrderPayout::query()->with('payment')->lockForUpdate()->findOrFail($payout->id);

            if ($payout->status !== OrderPayoutStatus::Disputed) {
                throw new InvalidOrderTransition(__('Only payouts a customer reported can be refunded here.'));
            }

            if ($payout->provider === PaymentProvider::Moolre && blank($manualReference)) {
                throw ValidationException::withMessages(['reference' => __('Send the refund from the Moolre wallet first, then enter its reference.')]);
            }

            $payment = Payment::query()->lockForUpdate()->findOrFail($payout->payment_id);

            if ($payment->status !== PaymentAttemptStatus::Success || $payment->refund_status === RefundStatus::Processed) {
                throw ValidationException::withMessages(['reference' => __('This payment has already been refunded or was never received.')]);
            }

            $payout->update([
                'status' => OrderPayoutStatus::Refunded,
                'resolution' => self::REFUNDING,
                'resolved_by' => $admin->id,
            ]);

            return $payout;
        });

        // 2. Send the money back. If Paystack refuses, nothing moved: reopen the dispute.
        try {
            $reference = $payout->provider === PaymentProvider::Paystack
                ? $this->refundPaystack->handle($payout->payment)
                : (string) $manualReference;
        } catch (PaystackException $exception) {
            // Unknown outcome: keep it claimed (never releasable) until someone checks Paystack.
            if ($exception->uncertain) {
                throw ValidationException::withMessages(['reference' => $exception->getMessage().' '.__('Check the Paystack dashboard before doing anything else with this order.')]);
            }

            $payout->update(['status' => OrderPayoutStatus::Disputed, 'resolution' => null, 'resolved_by' => null]);

            throw ValidationException::withMessages(['reference' => $exception->getMessage()]);
        }

        // 3. Record it. The payout already cannot be released, whatever happens here.
        return DB::transaction(function () use ($payout, $admin, $reference): OrderPayout {
            $payout->payment->update(['requires_refund' => true, 'metadata' => [...($payout->payment->metadata ?? []), 'refund_reason' => 'customer reported the order as not received']]);
            $this->markRefunded->handle($payout->payment, $admin, $reference);

            $payout->update(['resolution' => 'refunded', 'resolved_at' => now()]);

            return $payout;
        });
    }
}
