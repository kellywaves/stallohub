<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * A Ghana mobile money network a payment request can be sent through. The stored values are kept
 * from older records; moolreChannel() gives the code Moolre expects.
 */
enum MobileMoneyNetwork: string
{
    case Mtn = 'mtn';
    case Telecel = 'vod';
    case AirtelTigo = 'atl';

    /**
     * The network a number most likely belongs to, from its prefix. Only a guess: numbers can be
     * ported to another network, so staff always confirm it before a request is sent.
     *
     * @param  string  $phone  An international number such as +233241234567.
     */
    public static function guessFromPhone(string $phone): ?self
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (! str_starts_with($digits, '233') || mb_strlen($digits) !== 12) {
            return null;
        }

        $prefix = '0'.mb_substr($digits, 3, 2);

        foreach (self::cases() as $network) {
            if (in_array($prefix, $network->prefixes(), true)) {
                return $network;
            }
        }

        return null;
    }

    /**
     * @return list<array{value: string, label: string, prefixes: list<string>}>
     */
    public static function options(): array
    {
        return array_map(fn (self $network): array => [
            'value' => $network->value,
            'label' => $network->label(),
            'prefixes' => $network->prefixes(),
        ], self::cases());
    }

    /**
     * The local prefixes ("024", "055", …) the network was originally given.
     *
     * @return list<string>
     */
    public function prefixes(): array
    {
        return match ($this) {
            self::Mtn => ['024', '025', '053', '054', '055', '059'],
            self::Telecel => ['020', '050'],
            self::AirtelTigo => ['026', '027', '056', '057'],
        };
    }

    /**
     * The bank code Paystack expects for a mobile money transfer recipient on this network.
     */
    public function paystackBankCode(): string
    {
        return match ($this) {
            self::Mtn => 'MTN',
            self::Telecel => 'VOD',
            self::AirtelTigo => 'ATL',
        };
    }

    /**
     * The channel code Moolre expects for this network.
     */
    public function moolreChannel(): string
    {
        return match ($this) {
            self::Mtn => 'MTN',
            self::Telecel => 'TELECEL',
            self::AirtelTigo => 'AT',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Mtn => 'MTN MoMo',
            self::Telecel => 'Telecel Cash',
            self::AirtelTigo => 'AT Money',
        };
    }
}
