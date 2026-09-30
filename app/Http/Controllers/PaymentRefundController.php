<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RefundPayment;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

final class PaymentRefundController extends Controller
{
    /**
     * Starts a Paystack refund; the payment page then follows its progress from the webhooks.
     */
    public function store(Request $request, Payment $payment, RefundPayment $refundPayment): RedirectResponse
    {
        $this->authorize('refund', $payment);

        $refundPayment->handle($payment, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Refund started. Paystack will confirm when the money is back with the customer.')]);

        return back();
    }
}
