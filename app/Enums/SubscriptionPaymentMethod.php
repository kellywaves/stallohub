<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a business paid its monthly fee to the agent who called them.
 */
enum SubscriptionPaymentMethod: string
{
    case MobileMoney = 'mobile_money';
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $method): array => ['value' => $method->value, 'label' => $method->label()], self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::MobileMoney => 'Mobile money',
            self::Cash => 'Cash',
            self::BankTransfer => 'Bank transfer',
        };
    }
}
