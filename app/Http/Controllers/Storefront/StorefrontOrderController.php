<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\PlaceStorefrontOrder;
use App\Actions\StartOrderPayment;
use App\Enums\BusinessStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Exceptions\PaymentProviderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStorefrontOrderRequest;
use App\Models\Business;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final class StorefrontOrderController extends Controller
{
    /**
     * Places the order, then sends the customer to the Moolre checkout or to their order page. If Moolre
     * cannot start, the order is kept and the customer can pay again from their order page.
     */
    public function store(
        StoreStorefrontOrderRequest $request,
        Business $business,
        PlaceStorefrontOrder $placeOrder,
        StartOrderPayment $startPayment,
    ): Response|RedirectResponse {
        abort_unless($business->status === BusinessStatus::Active, 404);

        $order = $placeOrder->handle(
            $business,
            $request->customer(),
            $request->orderItems(),
            $request->orderDetails(),
            $request->paysOnline(),
            $request->validated('coupon_code'),
        );

        $orderPage = route('public-orders.show', $order->public_token);

        if (! $request->paysOnline()) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Order placed! You will pay when it is delivered.')]);

            return redirect($orderPage);
        }

        try {
            return Inertia::location($startPayment->handle($order));
        } catch (PaymentProviderException|InvalidOrderTransition $exception) {
            $message = $exception instanceof PaymentProviderException ? $exception->customerMessage() : $exception->getMessage();

            Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

            return redirect($orderPage);
        }
    }
}
