<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RequestOrderPayment;
use App\Exceptions\PaystackException;
use App\Http\Requests\StorePaymentRequestRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Sends the customer a mobile money approval prompt, so they can pay without opening the order link.
 */
final class OrderPaymentRequestController extends Controller
{
    public function store(StorePaymentRequestRequest $request, Order $order, RequestOrderPayment $requestPayment): RedirectResponse
    {
        try {
            $requestPayment->handle($order, $request->string('phone')->toString(), $request->network(), $request->user());
        } catch (PaystackException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment request sent. The customer has 3 minutes to approve it on their phone.')]);

        return back();
    }
}
