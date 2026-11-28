<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;

/**
 * What a payment provider says about one payment, in the app's terms, whichever provider sent it.
 * Webhooks and status checks are turned into this before ConfirmOnlinePayment reads them.
 */
final readonly class PaymentUpdate
{
    use CalculatesMoney;

    /**
     * The Paystack transaction fields worth keeping in the payment log. Everything else is dropped:
     * above all the reusable authorization_code (it can charge the card again), and card and customer details.
     */
    private const array PAYSTACK_KEPT_FIELDS = ['status', 'amount', 'currency', 'id', 'reference', 'channel', 'gateway_response', 'paid_at', 'fees'];

    private const array PAYSTACK_KEPT_AUTHORIZATION_FIELDS = ['last4', 'card_type', 'bank', 'channel', 'mobile_money_number'];

    /**
     * @param  PaymentProvider  $provider  Who sent it; it only applies to a payment started with that provider.
     * @param  string|null  $amount  The amount the provider says was paid, in cedis (e.g. "150.00").
     * @param  string|null  $currency  The currency it was paid in, when the provider says.
     * @param  array<string, mixed>  $payload  The provider's data, kept in the payment log.
     */
    public function __construct(
        public PaymentProvider $provider,
        public PaymentAttemptStatus $status,
        public ?string $amount,
        public ?string $transactionId,
        public ?string $payer,
        public array $payload,
        public ?string $currency = null,
    ) {
        //
    }

    /**
     * @param  array<string, mixed>  $data  Moolre's payment data: txstatus (0 pending, 1 success, 2 failed), amount, transactionid, payer.
     */
    public static function fromMoolre(array $data): self
    {
        return new self(
            provider: PaymentProvider::Moolre,
            status: match ((int) ($data['txstatus'] ?? 0)) {
                1 => PaymentAttemptStatus::Success,
                2 => PaymentAttemptStatus::Failed,
                default => PaymentAttemptStatus::Pending,
            },
            amount: isset($data['amount']) && is_scalar($data['amount']) ? (string) $data['amount'] : null,
            transactionId: isset($data['transactionid']) && is_scalar($data['transactionid']) ? (string) $data['transactionid'] : null,
            payer: isset($data['payer']) && is_scalar($data['payer']) ? (string) $data['payer'] : null,
            payload: $data,
        );
    }

    /**
     * @param  array<string, mixed>  $data  Paystack's transaction data: status, amount in pesewas, id, authorization, customer.
     */
    public static function fromPaystack(array $data): self
    {
        // Only the number that actually paid; the customer profile phone is not proof of who paid.
        $payer = $data['authorization']['mobile_money_number'] ?? null;

        return new self(
            provider: PaymentProvider::Paystack,
            status: match ($data['status'] ?? null) {
                'success' => PaymentAttemptStatus::Success,
                // "abandoned" only means the checkout is unfinished; the sweep gives up on it after the link expires.
                'failed', 'reversed' => PaymentAttemptStatus::Failed,
                default => PaymentAttemptStatus::Pending,
            },
            amount: isset($data['amount']) && is_numeric($data['amount']) ? self::fromMinor((int) $data['amount']) : null,
            transactionId: isset($data['id']) && is_scalar($data['id']) ? (string) $data['id'] : null,
            payer: is_scalar($payer) && $payer !== '' ? (string) $payer : null,
            payload: self::redactPaystack($data),
            currency: isset($data['currency']) && is_string($data['currency']) ? $data['currency'] : null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function redactPaystack(array $data): array
    {
        $kept = array_intersect_key($data, array_flip(self::PAYSTACK_KEPT_FIELDS));

        if (isset($data['authorization']) && is_array($data['authorization'])) {
            $kept['authorization'] = array_intersect_key($data['authorization'], array_flip(self::PAYSTACK_KEPT_AUTHORIZATION_FIELDS));
        }

        return $kept;
    }
}
