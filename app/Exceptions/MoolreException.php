<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Moolre refused a request or could not be reached. The message is Moolre's own wording, fine for
 * staff; customers get customerMessage() instead, and the original is logged.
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

    /**
     * A plain message for customers. Moolre's wording is logged for support.
     */
    public function customerMessage(): string
    {
        Log::warning('Moolre refused to start a customer payment.', ['code' => $this->moolreCode, 'message' => $this->getMessage()]);

        return __('We could not start the payment. Please try again in a moment.');
    }
}
