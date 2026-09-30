<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How the customer pays. It is informational only: every order follows the same lifecycle.
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case MobileMoney = 'mobile_money';
    case BankTransfer = 'bank_transfer';
    case Card = 'card';

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $method): array => [
            'value' => $method->value,
            'label' => $method->label(),
        ], self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::MobileMoney => 'Mobile money',
            self::BankTransfer => 'Bank transfer',
            self::Card => 'Card',
        };
    }
}
