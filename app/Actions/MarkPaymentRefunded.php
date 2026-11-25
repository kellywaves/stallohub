<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\RefundStatus;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records that StalloHub sent money that could not be applied to its order back to the customer,
 * outside the app (Moolre has no refund API). The row is locked so it is recorded once.
 */
final readonly class MarkPaymentRefunded
{
    /**
     * @throws ValidationException when the payment is not owed back to the customer.
     */
    public function handle(Payment $payment, User $admin, string $reference): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reference): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (! $payment->canBeRefunded()) {
                throw ValidationException::withMessages(['refund' => __('This payment is not owed back to the customer.')]);
            }

            $payment->update([
                'refund_status' => RefundStatus::Processed,
                'provider_refund_id' => $reference,
                'refund_requested_by' => $admin->id,
                'refund_requested_at' => now(),
                'refunded_at' => now(),
            ]);

            PaymentTransaction::query()->create([
                'payment_id' => $payment->id,
                'event' => 'refund.manual',
                'reference' => $payment->reference,
                'payload' => ['refund_reference' => $reference, 'recorded_by' => $admin->id],
                'processed_at' => now(),
            ]);

            return $payment;
        });
    }
}
