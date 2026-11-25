<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * Moolre refused a request or could not be reached. The message is safe to show to staff.
 */
final class MoolreException extends RuntimeException
{
    public ?string $moolreCode = null;

    public static function fromResponse(Response $response, string $fallback): self
    {
        $message = $response->json('message');

        $exception = new self(is_string($message) && $message !== '' ? $message : $fallback, $response->status());
        $exception->moolreCode = is_string($response->json('code')) ? $response->json('code') : null;

        return $exception;
    }
}
