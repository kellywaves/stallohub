<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ConfirmOrderReceived;
use App\Actions\ReportOrderNotReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportOrderNotReceivedRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * The customer confirms a delivered online-paid order arrived, or reports that it did not.
 */
final class OrderReceiptController extends Controller
{
    public function store(Request $request, Order $order, ConfirmOrderReceived $confirm): RedirectResponse
    {
        $confirm->handle($order, $request->string('code')->toString() ?: null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks for confirming. The shop will be paid.')]);

        return back();
    }

    public function problem(ReportOrderNotReceivedRequest $request, Order $order, ReportOrderNotReceived $report): RedirectResponse
    {
        $report->handle($order, $request->validated('note'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks for telling us. StalloHub will look into it and contact you.')]);

        return back();
    }
}
