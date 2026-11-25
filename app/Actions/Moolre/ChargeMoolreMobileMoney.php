<?php

declare(strict_types=1);

namespace App\Actions\Moolre;

use App\Enums\MobileMoneyNetwork;
use App\Exceptions\MoolreException;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Sends a mobile money approval prompt to the customer's phone. The outcome arrives later through
 * the webhook or a status check; this only says whether the prompt went out.
 */
final readonly class ChargeMoolreMobileMoney
{
    /**
     * The prompt was sent to the customer.
     */
    public const string PROMPT_SENT = 'TR099';

    /**
     * The number must be verified with a one-time code before it can be charged.
     */
    public const string OTP_REQUIRED = 'TP14';

    /**
     * Answers that leave the payment pending: it may still complete, so it is never failed on these.
     *
     * @var list<string>
     */
    public const array PENDING_CODES = ['TP11', 'TP18', 'PY01', 'PY02', 'TR01', 'TR02', 'APY10', 'APY16', 'ASL06', 'SYS500'];

    /**
     * @param  string  $localPhone  The payer's number in local format, such as 0241234567.
     * @return string Moolre's answer code: PROMPT_SENT or one of PENDING_CODES.
     *
     * @throws MoolreException when Moolre refuses the charge (with moolreCode OTP_REQUIRED for unverified numbers).
     */
    public function handle(Payment $payment, string $localPhone, MobileMoneyNetwork $network): string
    {
        try {
            $response = Http::moolre()
                ->withHeaders(['Idempotency-Key' => $payment->reference])
                ->post('/open/transact/payment', [
                    'type' => 1,
                    'channel' => $network->moolreChannel(),
                    'currency' => $payment->currency,
                    'payer' => $localPhone,
                    'amount' => $payment->amount,
                    'externalref' => $payment->reference,
                    'accountnumber' => (string) config('services.moolre.account_number'),
                    // The sandbox asks every new number for a one-time code; live refuses this flag.
                    ...(str_contains((string) config('services.moolre.base_url'), 'sandbox') ? ['skipotp' => true] : []),
                ]);
        } catch (ConnectionException) {
            return 'TP18';
        }

        $code = $response->json('code');

        if ($code === self::PROMPT_SENT || in_array($code, self::PENDING_CODES, true)) {
            return $code;
        }

        if ($response->json('status') === 1 && is_string($code)) {
            return $code;
        }

        throw MoolreException::fromResponse($response, __('Could not send the payment request. Please try again.'));
    }
}
