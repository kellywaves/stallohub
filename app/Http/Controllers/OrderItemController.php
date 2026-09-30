<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\ListOrderableProducts;
use App\Actions\UpdateOrderItems;
use App\Http\Requests\UpdateOrderItemRequest;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Changing what is on an order (items, quantities, discount, tax) while it is still unpaid.
 */
final class OrderItemController extends Controller
{
    public function edit(Order $order, ListOrderableProducts $listProducts): Response|RedirectResponse
    {
        $this->authorize('update', $order);

        if ($order->status->isFinal() || $order->isPaid()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Only unpaid orders can be changed.')]);

            return to_route('orders.show', $order);
        }

        $order->load(['items', 'business', 'customer:id,name,phone', 'coupon']);

        return Inertia::render('orders/edit-items', [
            'order' => [
                ...$order->only(['id', 'order_number', 'discount', 'tax']),
                'customer' => $order->customer?->only(['name', 'phone']),
                'coupon' => $order->coupon === null ? null : [
                    'code' => $order->coupon->code,
                    'summary' => $order->coupon->summary($order->business->currency ?? 'GHS'),
                ],
                'items' => $order->items->map(fn (OrderItem $item): array => [
                    ...$item->only(['product_id', 'product_variation_id', 'product_name', 'variation_name', 'quantity', 'unit_price']),
                ]),
            ],
            'products' => $listProducts->handle($order->business, $order->items->pluck('product_variation_id')->all()),
        ]);
    }

    public function update(UpdateOrderItemRequest $request, Order $order, UpdateOrderItems $updateItems): RedirectResponse
    {
        $updateItems->handle($order, $request->orderItems(), $request->amounts(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order updated. Send the customer the link again if the total changed.')]);

        return to_route('orders.show', $order);
    }
}
