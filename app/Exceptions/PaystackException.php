<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;

/**
 * Paystack refused a request or could not be reached. The message is Paystack's own, for logs.
 */
final class PaystackException extends PaymentProviderException
{
    /**
     * Paystack may have done it: the request timed out or failed on Paystack's side.
     */
    public bool $uncertain = false;

    public static function uncertain(string $message): self
    {
        $exception = new self($message);
        $exception->uncertain = true;

        return $exception;
    }

    public static function fromResponse(Response $response, string $fallback): self
    {
        $message = $response->json('message');

        return new self(is_string($message) && $message !== '' ? $message : $fallback, $response->status());
    }

    public function customerMessage(): string
    {
        Log::warning('Paystack refused to start a customer payment.', ['message' => $this->getMessage()]);

        return __('We could not start the payment. Please try again in a moment.');
    }
}
