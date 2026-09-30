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
     * The customer pays through Paystack from their order link. Once Paystack confirms the charge
     * the order records the real channel (mobile money, card or bank) instead.
     */
    case Online = 'online';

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

    /**
     * The ways money actually moves, for recording a payment taken directly or filtering payments.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function channelOptions(): array
    {
        return array_values(array_filter(
            self::options(),
            fn (array $option): bool => $option['value'] !== self::Online->value,
        ));
    }

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::MobileMoney => 'Mobile money',
            self::BankTransfer => 'Bank transfer',
            self::Card => 'Card',
            self::Online => 'Online (Paystack)',
        };
    }
}
