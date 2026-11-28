<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Actions\Payments\TransferResult;
use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Models\OrderPayout;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends a vendor's payout from the Paystack balance. The payout's transfer reference is Paystack's
 * reference, which it refuses to reuse, so a repeat never pays twice.
 */
final readonly class SendPaystackTransfer
{
    use CalculatesMoney;

    public function handle(OrderPayout $payout, string $recipientCode): TransferResult
    {
        try {
            $response = Http::paystack()->post('/transfer', [
                'source' => 'balance',
                'amount' => self::toMinor($payout->net),
                'recipient' => $recipientCode,
                'reference' => $payout->transfer_reference,
                'currency' => $payout->payment->currency,
                'reason' => 'StalloHub order #'.$payout->order->order_number,
            ]);
        } catch (ConnectionException) {
            return new TransferResult(PaymentAttemptStatus::Pending, null, 'unreachable');
        }

        $message = is_string($response->json('message')) ? $response->json('message') : null;

        // A server error or an answer we cannot read may still have sent the money: wait for the webhook.
        if ($response->serverError() || ! is_array($response->json())) {
            return new TransferResult(PaymentAttemptStatus::Pending, null, 'unknown');
        }

        if (! $response->successful() || $response->json('status') !== true) {
            return new TransferResult(PaymentAttemptStatus::Failed, null, $message ?: 'refused');
        }

        $transferCode = is_string($response->json('data.transfer_code')) ? $response->json('data.transfer_code') : null;

        return match ($response->json('data.status')) {
            'success' => new TransferResult(PaymentAttemptStatus::Success, $transferCode, $message),
            'failed', 'reversed' => new TransferResult(PaymentAttemptStatus::Failed, $transferCode, $message ?: 'failed'),
            'otp' => $this->otpRequired($transferCode),
            default => new TransferResult(PaymentAttemptStatus::Pending, $transferCode, $message),
        };
    }

    private function otpRequired(?string $transferCode): TransferResult
    {
        Log::critical('Paystack wants an OTP to finish a payout; turn off OTP for transfers on the Paystack dashboard.', ['transfer_code' => $transferCode]);

        return new TransferResult(PaymentAttemptStatus::Pending, $transferCode, 'otp');
    }
}
