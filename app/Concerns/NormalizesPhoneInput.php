<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Actions\NormalizePhoneNumber;

/**
 * For form requests: puts phone fields into international form before validation,
 * so rules and lookups see the same value that is stored.
 */
trait NormalizesPhoneInput
{
    /**
     * A phone number after normalisation: a plus sign and 9 to 15 digits.
     */
    public const string PHONE_PATTERN = '/^\+\d{9,15}$/';

    protected function normalizePhoneInput(string ...$fields): void
    {
        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_string($value) && mb_trim($value) !== '') {
                $this->merge([$field => app(NormalizePhoneNumber::class)->handle($value)]);
            }
        }
    }
}
