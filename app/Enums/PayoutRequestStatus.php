<?php

declare(strict_types=1);

namespace App\Enums;

enum PayoutRequestStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Rejected = 'rejected';

    /**
     * Pending and paid requests take money out of the balance; a rejected one gives it back.
     *
     * @return list<self>
     */
    public static function countedAgainstBalance(): array
    {
        return [self::Pending, self::Paid];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting to be paid',
            self::Paid => 'Paid',
            self::Rejected => 'Rejected',
        };
    }
}
