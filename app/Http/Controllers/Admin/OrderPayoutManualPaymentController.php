<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\MarkOrderPayoutPaidManually;
use App\Http\Controllers\Controller;
use App\Http\Requests\MarkOrderPayoutPaidRequest;
use App\Models\OrderPayout;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * "Mark paid" after a super-admin sent a payout by hand.
 */
final class OrderPayoutManualPaymentController extends Controller
{
    public function store(MarkOrderPayoutPaidRequest $request, OrderPayout $orderPayout, MarkOrderPayoutPaidManually $markPaid): RedirectResponse
    {
        $markPaid->handle($orderPayout, $request->user(), $request->string('reference')->trim()->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payout recorded. The business has been told.')]);

        return back();
    }
}
