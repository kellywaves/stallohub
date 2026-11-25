<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ConfirmOnlinePayment;
use App\Actions\Moolre\CheckMoolrePayment;
use App\Enums\PaymentAttemptStatus;
use App\Exceptions\MoolreException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

/**
 * Where Moolre sends the customer after checkout. The query string is never trusted: the order's
 * latest payment is checked with Moolre before anything changes. The webhook may already have
 * done the same work, which is fine; confirming is idempotent.
 */
final class OnlinePaymentReturnController extends Controller
{
    private const int CHECK_EVERY_SECONDS = 15;

    public function __invoke(Order $order, CheckMoolrePayment $check, ConfirmOnlinePayment $confirm): RedirectResponse
    {
        $payment = $order->payments()->where('provider', Payment::PROVIDER_MOOLRE)->latest()->first();

        if ($payment === null) {
            return to_route('public-orders.show', $order->public_token);
        }

        // Customers refresh this page while they wait; Moolre is asked at most once per window.
        if ($payment->status === PaymentAttemptStatus::Pending && Cache::add("moolre-status-check:{$payment->id}", true, self::CHECK_EVERY_SECONDS)) {
            try {
                $status = $check->handle($payment->reference);
                $payment = $confirm->handle($payment->reference, $status['raw'], 'return.check') ?? $payment;
            } catch (MoolreException) {
                // Moolre could not answer; the webhook or a later visit settles it.
            }
        }

        Inertia::flash('toast', match ($payment->refresh()->status) {
            PaymentAttemptStatus::Success => ['type' => 'success', 'message' => __('Payment received. Thank you!')],
            PaymentAttemptStatus::Pending => ['type' => 'info', 'message' => __('We are still confirming your payment. This page will update once it goes through.')],
            default => ['type' => 'error', 'message' => __('The payment did not go through. You can try again.')],
        });

        return to_route('public-orders.show', $order->public_token);
    }
}
