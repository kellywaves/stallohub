<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\ConfirmOnlinePayment;
use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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

    public function __invoke(Request $request, ConfirmOnlinePayment $confirm): Response
    {
        if (! $this->hasValidSignature($request)) {
            return response('Invalid signature', 401);
        }

        $event = (string) $request->input('event');
        $eventId = $request->header('X-Moolre-Event-Id') ?: $request->input('event_id');
        $eventId = is_string($eventId) && $eventId !== '' ? $eventId : null;
        $data = (array) $request->input('data', []);
        $reference = isset($data['externalref']) ? (string) $data['externalref'] : null;

        if ($reference !== null && in_array($event, ['payment.succeeded', 'payment.failed'], true)) {
            $confirm->handle($reference, $data, $event, $eventId);
        } elseif ($eventId === null || ! PaymentTransaction::query()->where('provider_event_id', $eventId)->exists()) {
            PaymentTransaction::query()->create([
                'event' => $event !== '' ? $event : 'unknown',
                'reference' => $reference,
                'provider_event_id' => $eventId,
                'payload' => $request->all(),
            ]);
        }

        return response('OK');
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
