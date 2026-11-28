<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\ResolveUncertainRefund;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveUncertainRefundRequest;
use App\Models\OrderPayout;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Records whether a refund Paystack never confirmed went through.
 */
final class OrderPayoutRefundOutcomeController extends Controller
{
    public function store(ResolveUncertainRefundRequest $request, OrderPayout $orderPayout, ResolveUncertainRefund $resolve): RedirectResponse
    {
        $refunded = $request->validated('outcome') === 'refunded';

        $resolve->handle($orderPayout, $request->user(), $refunded, $request->filled('reference') ? $request->string('reference')->trim()->toString() : null);

        Inertia::flash('toast', ['type' => 'success', 'message' => $refunded ? __('Refund recorded.') : __('The dispute is open again.')]);

        return back();
    }
}
