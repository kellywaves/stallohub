<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A payment provider refused or could not be reached. The message is the provider's own text, for
 * logs; customers only ever see customerMessage().
 */
abstract class PaymentProviderException extends RuntimeException
{
    abstract public function customerMessage(): string;
}
