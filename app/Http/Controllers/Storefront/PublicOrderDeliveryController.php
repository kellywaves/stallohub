<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Exceptions\InvalidOrderTransition;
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
    public function update(UpdatePublicOrderDeliveryRequest $request, Order $order): RedirectResponse
    {
        if (! $order->acceptsDeliveryChanges()) {
            throw new InvalidOrderTransition(__('This order is already being prepared. Message the shop to change the delivery details.'));
        }

        $order->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Delivery details saved.')]);

        return back();
    }
}
