<?php

declare(strict_types=1);

namespace App\Enums;

enum PayoutMethod: string
{
    case MobileMoney = 'mobile_money';
    case Bank = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::MobileMoney => 'Mobile money',
            self::Bank => 'Bank account',
        };
    }
}
