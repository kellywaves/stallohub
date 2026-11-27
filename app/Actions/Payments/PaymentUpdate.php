<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;

/**
 * What a payment provider says about one payment, in the app's terms, whichever provider sent it.
 * Webhooks and status checks are turned into this before ConfirmOnlinePayment reads them.
 */
final readonly class PaymentUpdate
{
    use CalculatesMoney;

    /**
     * @param  string|null  $amount  The amount the provider says was paid, in cedis (e.g. "150.00").
     * @param  array<string, mixed>  $payload  The provider's data, kept in the payment log.
     */
    public function __construct(
        public PaymentAttemptStatus $status,
        public ?string $amount,
        public ?string $transactionId,
        public ?string $payer,
        public array $payload,
    ) {
        //
    }

    /**
     * @param  array<string, mixed>  $data  Moolre's payment data: txstatus (0 pending, 1 success, 2 failed), amount, transactionid, payer.
     */
    public static function fromMoolre(array $data): self
    {
        return new self(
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
        $payer = $data['authorization']['mobile_money_number'] ?? $data['customer']['phone'] ?? null;

        return new self(
            status: match ($data['status'] ?? null) {
                'success' => PaymentAttemptStatus::Success,
                'failed', 'abandoned', 'reversed' => PaymentAttemptStatus::Failed,
                default => PaymentAttemptStatus::Pending,
            },
            amount: isset($data['amount']) && is_numeric($data['amount']) ? self::fromMinor((int) $data['amount']) : null,
            transactionId: isset($data['id']) && is_scalar($data['id']) ? (string) $data['id'] : null,
            payer: is_scalar($payer) && $payer !== '' ? (string) $payer : null,
            payload: $data,
        );
    }
}
