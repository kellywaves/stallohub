<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OneTimeCodePurpose;
use App\Models\OneTimeCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final readonly class ConsumeOneTimeCode
{
    public const int MAX_ATTEMPTS = 5;

    private const string DUMMY_HASH = '$2y$12$E9UACVYKO4K0wuREcMCetOw0SmEAjbZanIlFPZSBAvm8lh9cPxbhK';

    /**
     * Check a submitted code. A correct code is deleted so it works once; a wrong one counts
     * as an attempt, and the code is voided after the fifth.
     *
     * The row is locked while it is checked so concurrent guesses cannot exceed the attempt cap
     * and two correct submissions cannot both succeed.
     */
    public function handle(string $phone, OneTimeCodePurpose $purpose, string $code): bool
    {
        return DB::transaction(function () use ($phone, $purpose, $code): bool {
            $record = OneTimeCode::query()
                ->where('phone', $phone)
                ->where('purpose', $purpose->value)
                ->lockForUpdate()
                ->first();

            if ($record === null) {
                Hash::check($code, self::DUMMY_HASH);

                return false;
            }

            if ($record->expires_at->isPast()) {
                Hash::check($code, self::DUMMY_HASH);
                $record->delete();

                return false;
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                Hash::check($code, self::DUMMY_HASH);
                $record->delete();

                return false;
            }

            if (Hash::check($code, $record->code_hash)) {
                return OneTimeCode::query()->whereKey($record->id)->delete() === 1;
            }

            $record->increment('attempts');

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                $record->delete();
            }

            return false;
        });
    }
}
