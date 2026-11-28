<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ReportOrderNotReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportOrderNotReceivedRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The customer reports that an online-paid order never arrived, freezing the vendor's payout.
 */
final class OrderReceiptProblemController extends Controller
{
    public function store(ReportOrderNotReceivedRequest $request, Order $order, ReportOrderNotReceived $report): RedirectResponse
    {
        $report->handle($order, $request->validated('note'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks for telling us. StalloHub will look into it and contact you.')]);

        return back();
    }
}
