<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The page a customer opens from the WhatsApp link. The unguessable public token is the only
 * credential, so it shows just what the customer needs: no internal notes, costs or staff names.
 */
final class PublicOrderController extends Controller
{
    public function show(Order $order): Response
    {
        $order->load(['business:id,name,currency', 'business.media', 'items', 'customer:id,name']);

        return Inertia::render('public/order', [
            'order' => [
                'token' => $order->public_token,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'fulfillment_status' => $order->fulfillment_status->value,
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'tax' => $order->tax,
                'total' => $order->total,
                'currency' => $order->business->currency ?? 'GHS',
                'payment_method' => $order->payment_method->label(),
                'expires_at' => $order->expires_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
                'customer_name' => $order->customer?->name,
                'delivery' => $order->only(['delivery_address', 'delivery_city', 'delivery_region', 'delivery_landmark']),
                'accepts_delivery_changes' => $order->acceptsDeliveryChanges(),
                'items' => $order->items->map(fn (OrderItem $item): array => $item->only([
                    'id', 'product_name', 'variation_name', 'quantity', 'unit_price', 'total',
                ])),
            ],
            'business' => [
                'name' => $order->business->name,
                'logo_url' => $order->business->logoUrl('thumb') ?: null,
            ],
        ]);
    }
}
