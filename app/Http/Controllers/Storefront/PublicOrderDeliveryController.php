<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ConfirmOrderDelivery;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePublicOrderDeliveryRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class PublicOrderDeliveryController extends Controller
{
    /**
     * The customer confirms or corrects where the rider should bring the order.
     */
    public function update(UpdatePublicOrderDeliveryRequest $request, Order $order, ConfirmOrderDelivery $confirmDelivery): RedirectResponse
    {
        $confirmDelivery->handle($order, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Delivery details saved.')]);

        return back();
    }
}
