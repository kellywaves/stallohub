<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The state of one attempt to collect money for an order (a row in payments).
 * The order's own payment_status says whether the order as a whole is paid.
 */
enum PaymentAttemptStatus: string
{
    case Pending = 'pending';
    case Success = 'success';
    case Failed = 'failed';
    case Abandoned = 'abandoned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Success => 'Successful',
            self::Failed => 'Failed',
            self::Abandoned => 'Abandoned',
        };
    }
}
