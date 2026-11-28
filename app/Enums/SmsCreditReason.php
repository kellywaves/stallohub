<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a business's SMS credit balance changed.
 */
enum SmsCreditReason: string
{
    case TopUp = 'top_up';
    case BroadcastSpend = 'broadcast_spend';
    case BroadcastRefund = 'broadcast_refund';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::TopUp => 'Top-up',
            self::BroadcastSpend => 'Sent a broadcast',
            self::BroadcastRefund => 'Refund for failed texts',
            self::Adjustment => 'Adjustment',
        };
    }
}
