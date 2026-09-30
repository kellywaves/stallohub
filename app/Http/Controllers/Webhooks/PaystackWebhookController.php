<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Actions\ApplyPaystackRefundEvent;
use App\Actions\ConfirmPaystackPayment;
use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Paystack's server-to-server notifications. The signature (HMAC-SHA512 of the raw body with our secret
 * key) is checked before anything is read, so a forged "charge.success" can never mark an order paid.
 */
final class PaystackWebhookController extends Controller
{
    public function __invoke(Request $request, ConfirmPaystackPayment $confirm, ApplyPaystackRefundEvent $applyRefund): Response
    {
        $secret = (string) config('services.paystack.secret_key');
        $signature = (string) $request->header('x-paystack-signature');

        if ($secret === '' || ! hash_equals(hash_hmac('sha512', $request->getContent(), $secret), $signature)) {
            return response('Invalid signature', 401);
        }

        $event = (string) $request->input('event');
        $data = (array) $request->input('data', []);
        $reference = isset($data['reference']) ? (string) $data['reference'] : null;

        if ($reference !== null && str_starts_with($event, 'charge.')) {
            $confirm->handle($reference, $data, $event);
        } elseif (str_starts_with($event, 'refund.')) {
            $applyRefund->handle($event, $data);
        } else {
            PaymentTransaction::query()->create([
                'event' => $event !== '' ? $event : 'unknown',
                'reference' => $reference,
                'payload' => $request->all(),
            ]);
        }

        return response('OK');
    }
}
