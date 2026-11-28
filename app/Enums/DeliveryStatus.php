<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Whether one broadcast text reached Arkesel.
 */
enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting',
            self::Sent => 'Sent',
            self::Failed => 'Failed',
        };
    }
}
