<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a Paystack refund is, as reported by its refund.* webhooks.
 */
enum RefundStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case NeedsAttention = 'needs-attention';
    case Failed = 'failed';
    case Processed = 'processed';

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $status): array => [
            'value' => $status->value,
            'label' => $status->label(),
        ], self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Refund pending',
            self::Processing => 'Refund processing',
            self::NeedsAttention => 'Refund needs attention',
            self::Failed => 'Refund failed',
            self::Processed => 'Refunded',
        };
    }

    /**
     * A refund that is under way or done must not be started again; a failed one may be retried.
     */
    public function blocksNewRefund(): bool
    {
        return $this !== self::Failed;
    }
}
