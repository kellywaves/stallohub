<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a business's request for its own SMS sender name stands. Approved is the one in use;
 * approving a new one retires the old.
 */
enum SenderIdStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Retired => 'Replaced',
        };
    }
}
