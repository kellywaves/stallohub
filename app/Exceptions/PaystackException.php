<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * Paystack refused a request or could not be reached. The message is Paystack's own, which is
 * usually safe and useful to show (e.g. "Account number is invalid").
 */
final class PaystackException extends RuntimeException
{
    public static function fromResponse(Response $response, string $fallback): self
    {
        $message = $response->json('message');

        return new self(is_string($message) && $message !== '' ? $message : $fallback, $response->status());
    }
}
