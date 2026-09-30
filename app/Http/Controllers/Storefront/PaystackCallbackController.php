<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ConfirmPaystackPayment;
use App\Actions\Paystack\VerifyPaystackTransaction;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\PaystackException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Where Paystack sends the customer after checkout. The query string is not trusted: the
 * transaction is verified with Paystack before anything changes. The webhook may already have
 * done the same work, which is fine; confirming is idempotent.
 */
final class PaystackCallbackController extends Controller
{
    public function __invoke(Request $request, Order $order, VerifyPaystackTransaction $verify, ConfirmPaystackPayment $confirm): RedirectResponse
    {
        $reference = $request->string('reference')->toString();
        $payment = $order->payments()->where('reference', $reference)->first();

        if ($payment === null) {
            return to_route('public-orders.show', $order->public_token);
        }

        try {
            $payment = $confirm->handle($reference, $verify->handle($reference), 'callback.verify') ?? $payment;
        } catch (PaystackException) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('We are still confirming your payment. This page will update once it goes through.')]);

            return to_route('public-orders.show', $order->public_token);
        }

        Inertia::flash('toast', match ($payment->status) {
            PaymentAttemptStatus::Success => ['type' => 'success', 'message' => __('Payment received. Thank you!')],
            PaymentAttemptStatus::Pending => ['type' => 'info', 'message' => __('Approve the prompt on your phone to finish paying.')],
            default => ['type' => 'error', 'message' => __('The payment did not go through. You can try again.')],
        });

        return to_route('public-orders.show', $order->public_token);
    }
}
