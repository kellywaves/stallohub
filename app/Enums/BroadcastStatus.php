<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a bulk SMS stands: waiting for its time, being sent, done, called off before it started,
 * or stopped before anyone was texted (failure_reason says why).
 */
enum BroadcastStatus: string
{
    case Scheduled = 'scheduled';
    case Sending = 'sending';
    case Sent = 'sent';
    case Cancelled = 'cancelled';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Sending => 'Sending',
            self::Sent => 'Sent',
            self::Cancelled => 'Cancelled',
            self::Failed => 'Not sent',
        };
    }
}
