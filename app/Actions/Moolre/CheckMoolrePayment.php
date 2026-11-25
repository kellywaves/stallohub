<?php

declare(strict_types=1);

namespace App\Actions\Moolre;

use App\Exceptions\MoolreException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Asks Moolre what happened to a payment, by our reference. The safety net for a webhook that
 * has not arrived.
 */
final readonly class CheckMoolrePayment
{
    /**
     * txstatus is 0 pending, 1 successful, 2 failed.
     *
     * @return array{txstatus: int, amount: string|null, transactionid: string|null, raw: array<string, mixed>}
     *
     * @throws MoolreException when Moolre cannot be reached or does not know the payment.
     */
    public function handle(string $reference): array
    {
        try {
            $response = Http::moolre()->post('/open/transact/status', [
                'type' => 1,
                'idtype' => '1',
                'id' => $reference,
                'accountnumber' => (string) config('services.moolre.account_number'),
            ]);
        } catch (ConnectionException) {
            throw new MoolreException(__('Could not reach the payment provider.'));
        }

        $data = $response->json('data');

        if ($response->json('status') !== 1 || ! is_array($data)) {
            throw MoolreException::fromResponse($response, __('Could not check the payment.'));
        }

        return [
            'txstatus' => (int) ($data['txstatus'] ?? 0),
            'amount' => isset($data['amount']) ? (string) $data['amount'] : null,
            'transactionid' => isset($data['transactionid']) ? (string) $data['transactionid'] : null,
            'raw' => $data,
        ];
    }
}
