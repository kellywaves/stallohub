<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform-wide order listing, restricted to super-admins.
 */
final class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewPlatform', Order::class);

        $query = Order::query()
            ->with(['business:id,name,currency', 'customer:id,name,phone'])
            ->withCount('items');

        foreach ([
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'fulfillment_status' => FulfillmentStatus::class,
        ] as $filter => $enum) {
            if ($request->filled($filter) && ($value = $enum::tryFrom($request->string($filter)->toString())) !== null) {
                $query->where($filter, $value);
            }
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $like = '%'.$search.'%';

            $query->where(fn (Builder $orders): Builder => $orders
                ->where('order_number', 'like', $like)
                ->orWhere('tracking_code', 'like', $like)
                ->orWhereHas('business', fn (Builder $business): Builder => $business->where('name', 'like', $like))
                ->orWhereHas('customer', fn (Builder $customer): Builder => $customer
                    ->where('name', 'like', $like)
                    ->orWhere('phone', 'like', $like)));
        }

        $orders = $query->latest()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (Order $order): array => [
                ...$order->only(['id', 'order_number', 'tracking_code', 'total', 'created_at']),
                'business' => $order->business->only(['id', 'name', 'currency']),
                'customer' => $order->customer?->only(['id', 'name', 'phone']),
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'fulfillment_status' => $order->fulfillment_status->value,
                'payment_method' => $order->payment_method->label(),
                'items_count' => $order->getAttribute('items_count'),
            ]);

        return Inertia::render('admin/orders/index', [
            'orders' => $orders,
            'filters' => $request->only(['search', 'per_page', 'status', 'payment_status', 'fulfillment_status']),
            'statusOptions' => self::options(OrderStatus::cases()),
            'paymentStatusOptions' => self::options(PaymentStatus::cases()),
            'fulfillmentStatusOptions' => self::options(FulfillmentStatus::cases()),
        ]);
    }

    /**
     * @param  list<OrderStatus|PaymentStatus|FulfillmentStatus>  $cases
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $cases): array
    {
        return array_map(fn (OrderStatus|PaymentStatus|FulfillmentStatus $case): array => [
            'value' => $case->value,
            'label' => $case->label(),
        ], $cases);
    }
}
