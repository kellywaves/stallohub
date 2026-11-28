<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\ProductVariation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * A SKU for a variation the vendor left blank, e.g. "Kente print shirt" in Large → KPS-LAR-7Q3K.
 * The product's initials, the option's first letters (skipped for a product without options) and a
 * random suffix; SKUs are unique within a business, ignoring case, so a clash draws a new suffix.
 * The suffix never holds characters that are easy to misread aloud or by eye (0/O, 1/I/L).
 */
final readonly class GenerateProductSku
{
    private const int SUFFIX_LENGTH = 4;

    private const string FALLBACK = 'ITEM';

    private const string CONFUSABLE = '/[01IOL]/';

    public function handle(string $businessId, string $productName, ?string $optionName = null): string
    {
        $prefix = implode('-', array_filter([
            $this->productCode($productName),
            $optionName === null ? null : $this->optionCode($optionName),
        ]));

        do {
            $candidate = $prefix.'-'.$this->suffix();
        } while ($this->isTaken($businessId, $candidate));

        return $candidate;
    }

    /**
     * Redraws until the suffix is free of confusable characters; about half of all draws pass.
     */
    private function suffix(): string
    {
        do {
            $suffix = Str::upper(Str::random(self::SUFFIX_LENGTH));
        } while (preg_match(self::CONFUSABLE, $suffix) === 1);

        return $suffix;
    }

    /**
     * Initials of up to three words, or the first three letters of a single-word name.
     */
    private function productCode(string $productName): string
    {
        $words = $this->words($productName);

        if ($words === []) {
            return self::FALLBACK;
        }

        if (count($words) === 1) {
            return mb_substr($words[0], 0, 3);
        }

        return implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 3)));
    }

    private function optionCode(string $optionName): ?string
    {
        $code = mb_substr(implode('', $this->words($optionName)), 0, 3);

        return $code === '' ? null : $code;
    }

    /**
     * @return list<string>
     */
    private function words(string $name): array
    {
        $letters = preg_replace('/[^A-Z0-9 ]+/', '', mb_strtoupper(Str::ascii($name))) ?? '';

        return array_values(array_filter(explode(' ', $letters)));
    }

    private function isTaken(string $businessId, string $sku): bool
    {
        return ProductVariation::query()
            ->whereHas('product', fn (Builder $query): Builder => $query->where('business_id', $businessId))
            ->whereRaw('lower(sku) = ?', [mb_strtolower($sku)])
            ->exists();
    }
}
