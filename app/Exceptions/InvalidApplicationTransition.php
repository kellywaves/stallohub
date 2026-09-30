<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A business application step that is not allowed in its current state (e.g. editing it while
 * under review, or approving one that was never submitted).
 */
final class InvalidApplicationTransition extends RuntimeException
{
    //
}
