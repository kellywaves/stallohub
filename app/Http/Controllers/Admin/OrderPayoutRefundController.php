<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\RefundDisputedOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\RefundOrderPayoutRequest;
use App\Models\OrderPayout;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * "Refund customer" on a payout the customer reported as not received.
 */
final class OrderPayoutRefundController extends Controller
{
    public function store(RefundOrderPayoutRequest $request, OrderPayout $orderPayout, RefundDisputedOrder $refund): RedirectResponse
    {
        $refund->handle($orderPayout, $request->user(), $request->filled('reference') ? $request->string('reference')->trim()->toString() : null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Customer refunded. The vendor will not be paid for this order.')]);

        return back();
    }
}
