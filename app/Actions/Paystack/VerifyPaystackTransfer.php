<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Actions\Payments\TransferResult;
use App\Enums\PaymentAttemptStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Asks Paystack where a payout transfer stands, by its reference. A reversal comes back Failed
 * with the message "reversed"; anything unclear is Pending.
 */
final readonly class VerifyPaystackTransfer
{
    public function handle(string $reference): TransferResult
    {
        try {
            $response = Http::paystack()->get('/transfer/verify/'.rawurlencode($reference));
        } catch (ConnectionException) {
            return new TransferResult(PaymentAttemptStatus::Pending, null, 'unreachable');
        }

        $transferCode = is_string($response->json('data.transfer_code')) ? $response->json('data.transfer_code') : null;

        if (! $response->successful() || $response->json('status') !== true) {
            return new TransferResult(PaymentAttemptStatus::Pending, null, 'unknown');
        }

        return match ($response->json('data.status')) {
            'success' => new TransferResult(PaymentAttemptStatus::Success, $transferCode),
            'failed' => new TransferResult(PaymentAttemptStatus::Failed, $transferCode, 'failed'),
            'reversed' => new TransferResult(PaymentAttemptStatus::Failed, $transferCode, 'reversed'),
            default => new TransferResult(PaymentAttemptStatus::Pending, $transferCode),
        };
    }
}
