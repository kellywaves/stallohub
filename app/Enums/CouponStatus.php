<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The switch a merchant controls. Whether a coupon can be used right now also depends on its
 * dates and limits (see Coupon::availability()).
 */
enum CouponStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
        };
    }
}
