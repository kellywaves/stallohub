<?php

declare(strict_types=1);

namespace App\Concerns;

/**
 * Money is added up in whole pesewas (minor units) so totals never suffer floating-point rounding.
 */
trait CalculatesMoney
{
    protected static function toMinor(?string $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        [$whole, $fraction] = array_pad(explode('.', mb_ltrim($amount, '+')), 2, '0');

        return ((int) $whole * 100) + (int) mb_str_pad(mb_substr($fraction, 0, 2), 2, '0');
    }

    protected static function fromMinor(int $minor): string
    {
        return sprintf('%d.%02d', intdiv($minor, 100), $minor % 100);
    }
}
