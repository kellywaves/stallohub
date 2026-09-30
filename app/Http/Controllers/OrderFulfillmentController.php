<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\AdvanceFulfillment;
use App\Enums\FulfillmentStatus;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

final class OrderFulfillmentController extends Controller
{
    public function update(Request $request, Order $order, AdvanceFulfillment $advanceFulfillment): RedirectResponse
    {
        $this->authorize('update', $order);

        $step = FulfillmentStatus::from($request->validate([
            'fulfillment_status' => ['required', Rule::enum(FulfillmentStatus::class)->except([FulfillmentStatus::Unfulfilled])],
        ])['fulfillment_status']);

        $advanceFulfillment->handle($order, $step, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order is now :status.', ['status' => mb_strtolower($step->label())])]);

        return back();
    }
}
