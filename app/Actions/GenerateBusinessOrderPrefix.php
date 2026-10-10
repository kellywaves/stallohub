<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use Illuminate\Support\Str;

/**
 * The first part of every tracking code, e.g. "Kofi Kicks" → KOFI. Tracking codes are looked up
 * across all shops, so the prefix is unique platform-wide: a clash gets a number (KOFI2, KOF10).
 */
final readonly class GenerateBusinessOrderPrefix
{
    public const int MAX_LENGTH = 5;

    private const int BASE_LENGTH = 4;

    private const string FALLBACK = 'SHOP';

    public function handle(string $businessName): string
    {
        $base = $this->base($businessName);

        for ($suffix = 1; ; $suffix++) {
            $candidate = $suffix === 1
                ? $base
                : mb_substr($base, 0, self::MAX_LENGTH - mb_strlen((string) $suffix)).$suffix;

            if (! Business::query()->withTrashed()->where('order_prefix', $candidate)->exists()) {
                return $candidate;
            }
        }
    }

    /**
     * Letters of the first word, topped up from the next words when it is shorter than three.
     */
    private function base(string $businessName): string
    {
        $words = array_values(array_filter(
            explode(' ', mb_strtoupper(preg_replace('/[^A-Za-z ]+/', '', Str::ascii($businessName)) ?? '')),
        ));

        $base = $words[0] ?? '';

        foreach (array_slice($words, 1) as $word) {
            if (mb_strlen($base) >= 3) {
                break;
            }

            $base .= $word;
        }

        return mb_strlen($base) >= 2 ? mb_substr($base, 0, self::BASE_LENGTH) : self::FALLBACK;
    }
}
