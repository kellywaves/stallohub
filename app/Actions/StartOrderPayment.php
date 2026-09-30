<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Paystack\InitializePaystackTransaction;
use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\PaystackException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Starts an online payment for the order's current total and returns the Paystack checkout URL.
 * The money settles into the business's subaccount; the business bears Paystack's fee.
 */
final readonly class StartOrderPayment
{
    use CalculatesMoney;

    public function __construct(
        private LockOrder $lockOrder,
        private InitializePaystackTransaction $initializeTransaction,
    ) {
        //
    }

    /**
     * @throws InvalidOrderTransition when the order cannot be paid (closed, already paid, or no payout set up).
     * @throws PaystackException when Paystack cannot start the checkout.
     */
    public function handle(Order $order): string
    {
        $payment = DB::transaction(function () use ($order): Payment {
            $this->lockOrder->handle($order);

            if ($order->status->isFinal() || $order->isPaid()) {
                throw new InvalidOrderTransition(__('This order can no longer be paid online.'));
            }

            if (! $order->business->acceptsOnlinePayments()) {
                throw new InvalidOrderTransition(__('This shop does not take online payments yet. Pay as agreed with the shop.'));
            }

            // Only the newest attempt counts; earlier unfinished checkouts are left behind.
            $order->payments()->where('status', PaymentAttemptStatus::Pending)->update(['status' => PaymentAttemptStatus::Abandoned]);

            return $order->payments()->create([
                'business_id' => $order->business_id,
                'reference' => 'SH-'.$order->order_number.'-'.Str::upper(Str::random(10)),
                'provider' => Payment::PROVIDER_PAYSTACK,
                'amount' => $order->total,
                'currency' => $order->business->currency ?? 'GHS',
                'status' => PaymentAttemptStatus::Pending,
            ]);
        });

        try {
            return $this->initializeTransaction->handle([
                'email' => $this->customerEmail($order),
                'amount' => self::toMinor($payment->amount),
                'currency' => $payment->currency,
                'reference' => $payment->reference,
                'callback_url' => route('public-orders.payments.callback', $order->public_token),
                'subaccount' => $order->business->paystack_subaccount_code,
                'bearer' => 'subaccount',
                'channels' => ['mobile_money', 'card'],
                'metadata' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'business_id' => $order->business_id,
                    'cancel_action' => route('public-orders.show', $order->public_token),
                ],
            ]);
        } catch (PaystackException $exception) {
            $payment->update(['status' => PaymentAttemptStatus::Failed, 'metadata' => ['error' => $exception->getMessage()]]);

            throw $exception;
        }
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
