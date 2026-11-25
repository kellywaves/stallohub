<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\MarkPaymentRefunded;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * A super-admin records a refund they sent to the customer outside the app.
 */
final class PaymentRefundController extends Controller
{
    public function store(Request $request, Payment $payment, MarkPaymentRefunded $markRefunded): RedirectResponse
    {
        $this->authorize('markRefunded', $payment);

        $validated = $request->validate(['reference' => ['required', 'string', 'max:100']]);

        $markRefunded->handle($payment, $request->user(), mb_trim($validated['reference']));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Refund recorded.')]);

        return back();
    }
}
