<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\ApplyTransferUpdate;
use App\Actions\ConfirmOnlinePayment;
use App\Actions\Payments\PaymentUpdate;
use App\Actions\Payments\TransferResult;
use App\Enums\PaymentAttemptStatus;
use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Moolre's server-to-server notifications. The signature (HMAC-SHA256 of "timestamp.raw body" with
 * the wallet secret) is checked before anything is read, so a forged "payment.succeeded" can never
 * mark an order paid. Deliveries older than five minutes are refused to stop replays.
 *
 * Not gated on the online payments switch: payments started before it was turned off still settle.
 */
final class MoolreWebhookController extends Controller
{
    private const int TOLERANCE_SECONDS = 300;

    public function __invoke(Request $request, ConfirmOnlinePayment $confirm, ApplyTransferUpdate $applyTransfer): Response
    {
        if (! $this->hasValidSignature($request)) {
            return response('Invalid signature', 401);
        }

        $envelope = (array) $request->json()->all();
        $event = (string) ($envelope['event'] ?? $envelope['data']['event'] ?? '');
        $eventId = $request->header('X-Moolre-Event-Id') ?: ($envelope['event_id'] ?? $envelope['data']['event_id'] ?? null);
        $eventId = is_string($eventId) && $eventId !== '' ? $eventId : null;

        // Wallet webhooks carry their payments in data.hooks; collection callbacks carry one in data.
        $hooks = isset($envelope['data']['hooks']) && is_array($envelope['data']['hooks'])
            ? array_values($envelope['data']['hooks'])
            : [$envelope];

        foreach ($hooks as $index => $hook) {
            $hookEvent = (string) ($hook['event'] ?? $event);
            $data = $this->withoutSecret((array) ($hook['data'] ?? []));
            $reference = isset($data['externalref']) ? (string) $data['externalref'] : null;
            $hookEventId = $hook['event_id'] ?? (count($hooks) > 1 && $eventId !== null ? "{$eventId}:{$index}" : $eventId);
            $hookEventId = is_string($hookEventId) && $hookEventId !== '' ? $hookEventId : null;

            if ($reference !== null && in_array($hookEvent, ['payment.succeeded', 'payment.failed'], true)) {
                $confirm->handle($reference, PaymentUpdate::fromMoolre($data), $hookEvent, $hookEventId);

                continue;
            }

            if ($reference !== null && in_array($hookEvent, ['payout.succeeded', 'payout.failed', 'payout.reversed'], true)) {
                $transactionId = isset($data['transactionid']) && is_scalar($data['transactionid']) ? (string) $data['transactionid'] : null;
                $result = new TransferResult($hookEvent === 'payout.succeeded' ? PaymentAttemptStatus::Success : PaymentAttemptStatus::Failed, $transactionId, $hookEvent === 'payout.failed' ? 'failed' : null);
                $logged = array_intersect_key($data, array_flip(['txstatus', 'externalref', 'transactionid', 'amount', 'currency']));

                $applyTransfer->handle($reference, $result, $hookEvent, $hookEventId, ['event' => $hookEvent, 'data' => $logged], reversed: $hookEvent === 'payout.reversed');

                continue;
            }

            $this->record($hookEvent, $reference, $hookEventId, [...$hook, 'data' => $data]);
        }

        return response('OK');
    }

    /**
     * Moolre still sends a deprecated "secret" in every callback; it is never stored.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withoutSecret(array $data): array
    {
        unset($data['secret']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function record(string $event, ?string $reference, ?string $eventId, array $payload): void
    {
        try {
            PaymentTransaction::query()->firstOrCreate(
                $eventId === null ? ['id' => (string) Str::uuid()] : ['provider_event_id' => $eventId],
                ['event' => $event !== '' ? $event : 'unknown', 'reference' => $reference, 'payload' => $payload],
            );
        } catch (UniqueConstraintViolationException) {
            // A concurrent delivery of the same event already recorded it.
        }
    }

    private function hasValidSignature(Request $request): bool
    {
        $secret = (string) config('services.moolre.webhook_secret');

        if ($secret === '') {
            return false;
        }

        $parts = [];

        foreach (explode(',', (string) $request->header('X-Moolre-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', mb_trim($part), 2), 2, '');
            $parts[$key] = $value;
        }

        $timestamp = $parts['t'] ?? '';
        $signature = $parts['v1'] ?? '';

        if (! ctype_digit($timestamp) || $signature === '' || abs(now()->getTimestamp() - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $signature);
    }
}
