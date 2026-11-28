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
 * Paystack's server-to-server notifications. The signature (HMAC-SHA512 of the raw body with our secret
 * key) is checked before anything is read, so a forged "charge.success" can never mark an order paid.
 * It keeps answering after Paystack stops being the active provider, so payments it started still land.
 */
final class PaystackWebhookController extends Controller
{
    /**
     * What is kept from events the app does not act on. Card tokens and customer details never are.
     */
    private const array LOGGED_FIELDS = ['id', 'status', 'reference', 'transfer_code', 'amount', 'currency', 'domain', 'reason'];

    public function __invoke(Request $request, ConfirmOnlinePayment $confirm, ApplyTransferUpdate $applyTransfer): Response
    {
        $secret = (string) config('services.paystack.secret_key');
        $signature = (string) $request->header('x-paystack-signature');

        if ($secret === '' || ! hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature)) {
            return response('Invalid signature', 401);
        }

        $event = (string) $request->input('event');
        $data = (array) $request->input('data', []);
        $reference = isset($data['reference']) && is_scalar($data['reference']) ? (string) $data['reference'] : null;

        // Paystack sends no event id; the event name and its transaction id together identify one delivery.
        $eventId = isset($data['id']) && is_scalar($data['id']) ? $event.':'.$data['id'] : null;

        if ($reference !== null && in_array($event, ['charge.success', 'charge.failed'], true)) {
            $confirm->handle($reference, PaymentUpdate::fromPaystack($data), $event, $eventId);

            return response('OK');
        }

        if ($reference !== null && in_array($event, ['transfer.success', 'transfer.failed', 'transfer.reversed'], true)) {
            $transferCode = isset($data['transfer_code']) && is_string($data['transfer_code']) ? $data['transfer_code'] : null;
            $result = new TransferResult($event === 'transfer.success' ? PaymentAttemptStatus::Success : PaymentAttemptStatus::Failed, $transferCode, $event === 'transfer.failed' ? 'failed' : null);

            $applyTransfer->handle($reference, $result, $event, $eventId, ['event' => $event, 'data' => array_intersect_key($data, array_flip(self::LOGGED_FIELDS))], reversed: $event === 'transfer.reversed');

            return response('OK');
        }

        try {
            PaymentTransaction::query()->firstOrCreate(
                $eventId === null ? ['id' => (string) Str::uuid()] : ['provider_event_id' => $eventId],
                ['event' => $event !== '' ? $event : 'unknown', 'reference' => $reference, 'payload' => ['event' => $event, 'data' => array_intersect_key($data, array_flip(self::LOGGED_FIELDS))]],
            );
        } catch (UniqueConstraintViolationException) {
            // The same event is being recorded by a concurrent delivery.
        }

        return response('OK');
    }
}
