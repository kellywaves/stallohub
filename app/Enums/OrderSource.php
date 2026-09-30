<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderSource: string
{
    case Business = 'business';
    case Storefront = 'storefront';

    public function label(): string
    {
        return match ($this) {
            self::Business => 'Business',
            self::Storefront => 'Storefront',
        };
    }
}
