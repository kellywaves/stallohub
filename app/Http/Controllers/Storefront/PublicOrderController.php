<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Actions\ReportOrderNotReceived;
use App\Enums\BusinessStatus;
use App\Enums\OrderPayoutStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderPayout;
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
        $order->load(['business:id,name,slug,status,currency,phone', 'business.media', 'items', 'customer:id,name', 'coupon:id,code', 'payout']);

        return Inertia::render('public/order', [
            'order' => [
                'token' => $order->public_token,
                'order_number' => $order->order_number,
                'tracking_code' => $order->tracking_code,
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'fulfillment_status' => $order->fulfillment_status->value,
                'subtotal' => $order->subtotal,
                'discount' => $order->discount,
                'coupon_discount' => $order->coupon_discount,
                'coupon_code' => $order->coupon?->code,
                'accepts_coupons' => ! $order->status->isFinal() && ! $order->isPaid(),
                'tax' => $order->tax,
                'total' => $order->total,
                'currency' => $order->business->currency ?? 'GHS',
                'payment_method' => $order->payment_method->label(),
                'expires_at' => $order->expires_at?->toIso8601String(),
                'created_at' => $order->created_at?->toIso8601String(),
                'customer_name' => $order->customer?->name,
                'delivery' => $order->only(['delivery_address', 'delivery_city', 'delivery_region', 'delivery_country', 'delivery_latitude', 'delivery_longitude', 'delivery_mapbox_id', 'delivery_landmark']),
                'accepts_delivery_changes' => $order->acceptsDeliveryChanges(),
                'can_pay_online' => ! $order->status->isFinal() && ! $order->isPaid() && $order->business->acceptsOnlinePayments(),
                'items' => $order->items->map(fn (OrderItem $item): array => $item->only([
                    'id', 'product_name', 'variation_name', 'quantity', 'unit_price', 'total',
                ])),
            ],
            'receipt' => $this->receipt($order->payout),
            'business' => [
                'name' => $order->business->name,
                'logo_url' => $order->business->logoUrl('thumb') ?: null,
                'store_url' => $order->business->status === BusinessStatus::Active ? route('storefront.show', $order->business) : null,
                'whatsapp_url' => $order->business->phone
                    ? 'https://wa.me/'.preg_replace('/\D+/', '', $order->business->phone).'?text='.rawurlencode("Hi {$order->business->name}, about my order #{$order->order_number}")
                    : null,
            ],
        ]);
    }

    /**
     * Whether the customer can confirm the order arrived or report that it did not.
     *
     * @return array{can_confirm: bool, can_report: bool, state: string, report_until: string|null}|null
     */
    private function receipt(?OrderPayout $payout): ?array
    {
        if ($payout === null) {
            return null;
        }

        $canReport = ReportOrderNotReceived::canBeReported($payout);

        return [
            'can_confirm' => $payout->status === OrderPayoutStatus::Held && $payout->delivered_at !== null && $payout->confirmed_at === null,
            'can_report' => $canReport,
            'state' => match (true) {
                $payout->status === OrderPayoutStatus::Disputed || $payout->disputed_at !== null => 'reported',
                $payout->confirmed_at !== null => 'confirmed',
                $canReport => 'waiting',
                default => 'closed',
            },
            'report_until' => $canReport ? $payout->release_due_at?->toIso8601String() : null,
        ];
    }
}
