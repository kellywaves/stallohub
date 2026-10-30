<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Paystack\ChargePaystackMobileMoney;
use App\Actions\Paystack\VerifyPaystackTransaction;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\PaystackException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sends a mobile money approval prompt for the order's current total to a phone the shop chose.
 * The customer approves it with their PIN; Paystack then confirms the payment through the same
 * webhook as checkout. The phone is used for this payment only and never saved to the customer.
 */
final readonly class RequestOrderPayment
{
    /**
     * Networks give the customer 180 seconds to approve; a little slack covers the webhook.
     */
    public const int APPROVAL_WINDOW_SECONDS = 200;

    private const int MAX_REQUESTS_PER_HOUR = 5;

    public function __construct(
        private LockOrder $lockOrder,
        private OpenPaystackPayment $openPayment,
        private ChargePaystackMobileMoney $chargeMobileMoney,
        private VerifyPaystackTransaction $verify,
        private ConfirmPaystackPayment $confirm,
    ) {
        //
    }

    /**
     * The payment request still waiting for the customer to approve, if any.
     */
    public static function waitingOn(Order $order): ?Payment
    {
        return $order->payments()
            ->where('status', PaymentAttemptStatus::Pending)
            ->whereNotNull('metadata->payment_request')
            ->where('created_at', '>', now()->subSeconds(self::APPROVAL_WINDOW_SECONDS))
            ->latest()
            ->first();
    }

    /**
     * @param  string  $phone  An international Ghana number such as +233241234567.
     *
     * @throws InvalidOrderTransition when the order cannot be paid or a request was sent too recently.
     * @throws PaystackException when Paystack cannot send the prompt.
     */
    public function handle(Order $order, string $phone, MobileMoneyNetwork $network, User $requestedBy): Payment
    {
        $payment = DB::transaction(function () use ($order, $phone, $network, $requestedBy): Payment {
            $this->lockOrder->handle($order);

            if (self::waitingOn($order) !== null) {
                throw new InvalidOrderTransition(__('A payment request is already waiting for the customer. Give them a few minutes to approve it.'));
            }

            if (RateLimiter::tooManyAttempts(self::rateLimitKey($order), self::MAX_REQUESTS_PER_HOUR)) {
                throw new InvalidOrderTransition(__('Too many payment requests for this order. Share the order link instead, or try again later.'));
            }

            $payment = $this->openPayment->handle($order, [
                'payment_request' => [
                    'phone' => $phone,
                    'network' => $network->value,
                    'requested_by' => $requestedBy->id,
                ],
            ]);

            RateLimiter::increment(self::rateLimitKey($order), 3600);

            return $payment;
        });

        try {
            $charge = $this->chargeMobileMoney->handle([
                ...$this->openPayment->payload($payment),
                'mobile_money' => [
                    'phone' => '0'.mb_substr($phone, 4),
                    'provider' => $network->value,
                ],
            ]);
        } catch (PaystackException $exception) {
            $payment->update([
                'status' => PaymentAttemptStatus::Failed,
                'metadata' => [...($payment->metadata ?? []), 'error' => $exception->getMessage()],
            ]);

            throw $exception;
        }

        if (($charge['status'] ?? null) === 'send_otp') {
            $payment->update(['status' => PaymentAttemptStatus::Failed, 'metadata' => [...($payment->metadata ?? []), 'error' => 'send_otp']]);

            throw new PaystackException(__('This number needs a one-time code to pay. Share the order link so the customer can pay from their phone.'));
        }

        $payment->update(['metadata' => [...($payment->metadata ?? []), 'display_text' => $charge['display_text'] ?? null]]);

        // Test charges (and some live ones) are approved at once, and a webhook cannot reach a local
        // machine, so confirm with Paystack now instead of waiting for it.
        if (($charge['status'] ?? null) === 'success') {
            $this->confirm->handle($payment->reference, $this->verify->handle($payment->reference), 'request.verify');
        }

        return $payment->refresh();
    }

    private static function rateLimitKey(Order $order): string
    {
        return 'payment-request:'.$order->id;
    }
}
