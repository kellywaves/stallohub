<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Paystack\CreatePaystackRefund;
use App\Concerns\CalculatesMoney;
use App\Enums\RefundStatus;
use App\Exceptions\PaystackException;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sends money that could not be applied to its order back to the customer, in full.
 */
final readonly class RefundPayment
{
    use CalculatesMoney;

    public function __construct(private CreatePaystackRefund $createRefund)
    {
        //
    }

    /**
     * The row is locked while Paystack is asked, so two clicks can never refund twice.
     *
     * @throws ValidationException when the payment cannot be refunded or Paystack refuses.
     */
    public function handle(Payment $payment, User $requestedBy): Payment
    {
        return DB::transaction(function () use ($payment, $requestedBy): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (! $payment->canBeRefunded()) {
                throw ValidationException::withMessages(['refund' => __('This payment cannot be refunded.')]);
            }

            $amountMinor = (int) ($payment->metadata['paid_amount_minor'] ?? self::toMinor($payment->amount));
            $currency = mb_strtoupper((string) ($payment->metadata['paid_currency'] ?? $payment->currency));

            try {
                $refund = $this->createRefund->handle(
                    (string) $payment->provider_transaction_id,
                    $amountMinor,
                    $currency,
                    __('Refund for :reference by :email', ['reference' => $payment->reference, 'email' => $requestedBy->email ?? $requestedBy->phone]),
                );
            } catch (PaystackException $exception) {
                throw ValidationException::withMessages(['refund' => $exception->getMessage()]);
            }

            $payment->update([
                'refund_status' => RefundStatus::tryFrom((string) ($refund['status'] ?? '')) ?? RefundStatus::Pending,
                'provider_refund_id' => isset($refund['id']) ? (string) $refund['id'] : null,
                'refund_requested_by' => $requestedBy->id,
                'refund_requested_at' => now(),
            ]);

            PaymentTransaction::query()->create([
                'payment_id' => $payment->id,
                'event' => 'refund.requested',
                'reference' => $payment->reference,
                'payload' => $refund,
                'processed_at' => now(),
            ]);

            return $payment;
        });
    }
}
