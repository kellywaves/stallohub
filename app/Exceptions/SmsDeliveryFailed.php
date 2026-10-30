<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;
use Throwable;

/**
 * Arkesel refused a text message or could not be reached.
 */
final class SmsDeliveryFailed extends RuntimeException
{
    public static function fromResponse(Response $response): self
    {
        $message = $response->json('message');

        return new self(is_string($message) && $message !== '' ? $message : 'The SMS provider rejected the message.', $response->status());
    }

    public static function unreachable(Throwable $previous): self
    {
        return new self('The SMS provider could not be reached.', 0, $previous);
    }
}
