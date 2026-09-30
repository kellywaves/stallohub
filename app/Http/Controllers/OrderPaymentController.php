<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\MarkOrderPaid;
use App\Actions\MarkOrderPaymentFailed;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Records the outcome of a payment taken outside the app (cash, MoMo, bank transfer).
 */
final class OrderPaymentController extends Controller
{
    public function update(Request $request, Order $order, MarkOrderPaid $markPaid, MarkOrderPaymentFailed $markFailed): RedirectResponse
    {
        $this->authorize('update', $order);

        $outcome = $request->validate([
            'payment_status' => ['required', Rule::in(['paid', 'failed'])],
        ])['payment_status'];

        if ($outcome === 'paid') {
            $markPaid->handle($order, $request->user());
        } else {
            $markFailed->handle($order);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $outcome === 'paid' ? __('Payment recorded.') : __('Payment marked as failed.')]);

        return back();
    }
}
