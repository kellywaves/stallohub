<?php

declare(strict_types=1);

namespace App\Actions;

use App\Actions\Moolre\ChargeMoolreMobileMoney;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\MoolreException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sends a mobile money approval prompt for the order's current total to a phone the shop chose.
 * The customer approves it with their PIN; Moolre then confirms the payment through the same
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
        private OpenOnlinePayment $openPayment,
        private ChargeMoolreMobileMoney $chargeMobileMoney,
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
     * @throws MoolreException when Moolre cannot send the prompt.
     */
    public function handle(Order $order, string $phone, MobileMoneyNetwork $network, User $requestedBy): Payment
    {
        $payment = DB::transaction(function () use ($order, $phone, $network, $requestedBy): Payment {
            $this->lockOrder->handle($order);

            // Mobile money prompts are sent through Moolre only; with Paystack active, customers pay from the order link.
            if (PaymentProvider::active() !== PaymentProvider::Moolre) {
                throw new InvalidOrderTransition(__('Online payment is not available right now. Pay as agreed with the shop.'));
            }

            if (self::waitingOn($order) !== null) {
                throw new InvalidOrderTransition(__('A payment request is already waiting for the customer. Give them a few minutes to approve it.'));
            }

            if (RateLimiter::tooManyAttempts(self::rateLimitKey($order), self::MAX_REQUESTS_PER_HOUR)) {
                throw new InvalidOrderTransition(__('Too many payment requests for this order. Share the order link instead, or try again later.'));
            }

            $payment = $this->openPayment->handle($order, PaymentProvider::Moolre, [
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
            $this->chargeMobileMoney->handle($payment, '0'.mb_substr($phone, 4), $network);
        } catch (MoolreException $exception) {
            $otpRequired = $exception->moolreCode === ChargeMoolreMobileMoney::OTP_REQUIRED;

            $payment->update([
                'status' => PaymentAttemptStatus::Failed,
                'metadata' => [...($payment->metadata ?? []), 'error' => $otpRequired ? 'otp_required' : $exception->getMessage()],
            ]);

            throw $otpRequired
                ? new MoolreException(__('This number needs a one-time code to pay. Share the order link so the customer can pay from their phone.'))
                : $exception;
        }

        return $payment->refresh();
    }

    private static function rateLimitKey(Order $order): string
    {
        return 'payment-request:'.$order->id;
    }
}
