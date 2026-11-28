<?php

declare(strict_types=1);

namespace App\Actions\Moolre;

use App\Actions\Payments\TransferResult;
use App\Enums\MobileMoneyNetwork;
use App\Enums\PaymentAttemptStatus;
use App\Models\OrderPayout;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Sends a vendor's payout from the Moolre wallet to their mobile money number. Transfers need the
 * private key. The payout's transfer reference is both the externalref (unique on the wallet) and
 * the Idempotency-Key, so a repeat never pays twice.
 */
final readonly class SendMoolreTransfer
{
    /**
     * Codes Moolre gives for a transfer that has been paid.
     */
    private const array SUCCESS_CODES = ['TR08', 'OBGH01', 'OTGH01'];

    public function handle(OrderPayout $payout, MobileMoneyNetwork $network, string $localNumber): TransferResult
    {
        try {
            // Not Http::moolre(): Moolre refuses a transfer that also carries the public key
            // (X-API-PUBKEY) with IN01 "Authentication Error", so only the private key is sent.
            $response = Http::baseUrl((string) config('services.moolre.base_url'))
                ->withHeaders([
                    'X-API-USER' => (string) config('services.moolre.user'),
                    'X-API-KEY' => (string) config('services.moolre.private_key'),
                    'Idempotency-Key' => (string) $payout->transfer_reference,
                ])
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post('/open/transact/transfer', [
                    'type' => 1,
                    'channel' => $network->moolreChannel(),
                    'currency' => $payout->payment->currency,
                    'amount' => $payout->net,
                    'receiver' => $localNumber,
                    'externalref' => $payout->transfer_reference,
                    'reference' => 'StalloHub order #'.$payout->order->order_number,
                    'accountnumber' => (string) config('services.moolre.account_number'),
                ]);
        } catch (ConnectionException) {
            return new TransferResult(PaymentAttemptStatus::Pending, null, 'unreachable');
        }

        // A server error or an answer we cannot read may still have sent the money: wait for the webhook.
        if ($response->serverError() || ! is_array($response->json())) {
            return new TransferResult(PaymentAttemptStatus::Pending, null, 'unknown');
        }

        $code = $response->json('code');
        $txstatus = $response->json('data.txstatus');
        $transactionId = $response->json('data.transactionid');
        $transactionId = is_scalar($transactionId) ? (string) $transactionId : null;
        $message = $response->json('message');
        $message = is_array($message) ? implode(' ', array_filter($message, is_string(...))) : (is_string($message) ? $message : null);

        if ((string) $response->json('status') === '1' && ((int) $txstatus === 1 || in_array($code, self::SUCCESS_CODES, true))) {
            return new TransferResult(PaymentAttemptStatus::Success, $transactionId, $message);
        }

        if ((int) $txstatus === 2 || ((string) $response->json('status') === '0' && ! in_array($code, ChargeMoolreMobileMoney::PENDING_CODES, true))) {
            return new TransferResult(PaymentAttemptStatus::Failed, $transactionId, $message ?: (is_string($code) ? $code : 'failed'));
        }

        return new TransferResult(PaymentAttemptStatus::Pending, $transactionId, $message);
    }
}
