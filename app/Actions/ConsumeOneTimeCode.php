<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OneTimeCodePurpose;
use App\Models\OneTimeCode;
use Illuminate\Support\Facades\Hash;

final readonly class ConsumeOneTimeCode
{
    public const int MAX_ATTEMPTS = 5;

    /**
     * Check a submitted code. A correct code is deleted so it works once; a wrong one counts
     * as an attempt, and the code is voided after the fifth.
     */
    public function handle(string $phone, OneTimeCodePurpose $purpose, string $code): bool
    {
        $record = OneTimeCode::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose->value)
            ->first();

        if ($record === null) {
            return false;
        }

        if ($record->expires_at->isPast()) {
            $record->delete();

            return false;
        }

        if (Hash::check($code, $record->code_hash)) {
            $record->delete();

            return true;
        }

        $record->increment('attempts');

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            $record->delete();
        }

        return false;
    }
}
