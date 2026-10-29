<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a new Paystack payment attempt for the order's current total, whether the customer pays
 * through checkout or approves a mobile money request. Only the newest attempt counts: earlier
 * unfinished ones are left behind.
 */
final readonly class OpenPaystackPayment
{
    use CalculatesMoney;

    public function __construct(private LockOrder $lockOrder)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $metadata  Stored on the payment, e.g. who requested it and how.
     *
     * @throws InvalidOrderTransition when the order cannot be paid (closed, already paid, or no payout set up).
     */
    public function handle(Order $order, array $metadata = []): Payment
    {
        return DB::transaction(function () use ($order, $metadata): Payment {
            $this->lockOrder->handle($order);

            if ($order->status->isFinal() || $order->isPaid()) {
                throw new InvalidOrderTransition(__('This order can no longer be paid online.'));
            }

            if (! $order->business->acceptsOnlinePayments()) {
                throw new InvalidOrderTransition(__('This shop does not take online payments yet. Pay as agreed with the shop.'));
            }

            $order->payments()->where('status', PaymentAttemptStatus::Pending)->update(['status' => PaymentAttemptStatus::Abandoned]);

            return $order->payments()->create([
                'business_id' => $order->business_id,
                'reference' => 'SH-'.$order->order_number.'-'.Str::upper(Str::random(10)),
                'provider' => Payment::PROVIDER_PAYSTACK,
                'amount' => $order->total,
                'currency' => $order->business->currency ?? 'GHS',
                'status' => PaymentAttemptStatus::Pending,
                'metadata' => $metadata === [] ? null : $metadata,
            ])->setRelation('order', $order);
        });
    }

    /**
     * The fields every Paystack charge for this payment carries: the money settles into the
     * business's subaccount and the business bears Paystack's fee.
     *
     * @return array<string, mixed>
     */
    public function payload(Payment $payment): array
    {
        $order = $payment->order;

        return [
            'email' => $this->customerEmail($order),
            'amount' => self::toMinor($payment->amount),
            'currency' => $payment->currency,
            'reference' => $payment->reference,
            'subaccount' => $order->business->paystack_subaccount_code,
            'bearer' => 'subaccount',
            'metadata' => [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'business_id' => $order->business_id,
            ],
        ];
    }

    /**
     * Paystack requires an email; customers often only have a phone number.
     */
    private function customerEmail(Order $order): string
    {
        $email = $order->customer?->email;

        if (filled($email)) {
            return $email;
        }

        $local = preg_replace('/\D+/', '', (string) $order->customer?->phone) ?: 'order-'.$order->order_number;

        return $local.'@'.config('services.paystack.customer_email_domain');
    }
}
