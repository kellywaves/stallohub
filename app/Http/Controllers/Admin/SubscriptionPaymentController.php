<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\RecordSubscriptionPayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubscriptionPaymentRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class SubscriptionPaymentController extends Controller
{
    public function store(StoreSubscriptionPaymentRequest $request, Business $business, RecordSubscriptionPayment $recordPayment): RedirectResponse
    {
        $payment = $recordPayment->handle($business, $request->user(), $request->details());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment recorded. Receipt :number was texted to the business.', ['number' => $payment->receiptNumber()])]);

        return back();
    }
}
