<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryTransactionType: string
{
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case Return = 'return';
    case Reservation = 'reservation';
    case Release = 'release';

    /**
     * Types a person can record by hand; sales, reservations and releases come from orders.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Purchase, self::Adjustment, self::Return];
    }

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Purchase',
            self::Sale => 'Sale',
            self::Adjustment => 'Adjustment',
            self::Return => 'Return',
            self::Reservation => 'Reservation',
            self::Release => 'Release',
        };
    }

    /**
     * The direction stock must move for this type: 1 in, -1 out, 0 either way.
     */
    public function direction(): int
    {
        return match ($this) {
            self::Purchase, self::Return, self::Release => 1,
            self::Sale, self::Reservation => -1,
            self::Adjustment => 0,
        };
    }
}
