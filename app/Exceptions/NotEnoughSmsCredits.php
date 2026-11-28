<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A business tried to spend more SMS credits than it has.
 */
final class NotEnoughSmsCredits extends RuntimeException
{
    public static function forBalance(int $needed, int $balance): self
    {
        return new self("This needs {$needed} SMS credits and the balance is {$balance}.");
    }
}
