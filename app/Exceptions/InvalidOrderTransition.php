<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * An order action that is not allowed in the order's current state (e.g. cancelling a paid order).
 */
final class InvalidOrderTransition extends RuntimeException
{
    //
}
