<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where the vendor's share of an online-paid order stands.
 */
enum OrderPayoutStatus: string
{
    /** Paid, waiting for delivery and the customer's confirmation (or the waiting period). */
    case Held = 'held';

    /** The customer said they did not receive the order; frozen until a super-admin decides. */
    case Disputed = 'disputed';

    /** Transfer sent, waiting for the provider's final answer. */
    case Releasing = 'releasing';

    case Paid = 'paid';

    /** The transfer failed or was reversed, or the payout must be sent by hand; an admin retries it. */
    case Failed = 'failed';

    /** A super-admin refunded the customer; nothing is paid out. */
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Held => 'Held',
            self::Disputed => 'Customer reported a problem',
            self::Releasing => 'Sending',
            self::Paid => 'Paid',
            self::Failed => 'Needs attention',
            self::Refunded => 'Refunded to customer',
        };
    }

    /**
     * Money can be sent from this state; anything else has already been sent or settled.
     */
    public function canBeReleased(): bool
    {
        return in_array($this, [self::Held, self::Disputed, self::Failed], true);
    }
}
