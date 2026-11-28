<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\PaymentAttemptStatus;

/**
 * What a provider said when asked to send a payout: Success, Failed (with a reason), or Pending
 * when the final answer comes later by webhook. A transfer whose result is unknown is Pending,
 * never Failed: the money may already have left.
 */
final readonly class TransferResult
{
    public function __construct(
        public PaymentAttemptStatus $status,
        public ?string $providerTransferId = null,
        public ?string $message = null,
    ) {
        //
    }

    public static function failed(string $reason): self
    {
        return new self(PaymentAttemptStatus::Failed, null, $reason);
    }
}
