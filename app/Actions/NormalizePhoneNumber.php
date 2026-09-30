<?php

declare(strict_types=1);

namespace App\Actions;

/**
 * Stores phone numbers in one international format (+233241234567) so "024 123 4567",
 * "0241234567" and "+233 24 123 4567" all match the same customer.
 */
final readonly class NormalizePhoneNumber
{
    /**
     * @var array<string, string>
     */
    private const array DIALING_CODES = [
        'GH' => '233',
        'NG' => '234',
        'CI' => '225',
        'TG' => '228',
        'BF' => '226',
        'KE' => '254',
    ];

    public function handle(string $phone, ?string $countryCode = 'GH'): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $dialingCode = self::DIALING_CODES[mb_strtoupper($countryCode ?? 'GH')] ?? self::DIALING_CODES['GH'];

        return match (true) {
            str_starts_with(mb_trim($phone), '+') => '+'.$digits,
            str_starts_with($digits, '00') => '+'.mb_substr($digits, 2),
            str_starts_with($digits, '0') => '+'.$dialingCode.mb_substr($digits, 1),
            str_starts_with($digits, $dialingCode) => '+'.$digits,
            default => '+'.$dialingCode.$digits,
        };
    }
}
