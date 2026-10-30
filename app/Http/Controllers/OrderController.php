<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\AssignOrderTrackingCode;
use App\Actions\BuildOrderWhatsAppLink;
use App\Actions\CreateOrder;
use App\Actions\ListOrderableProducts;
use App\Actions\RequestOrderPayment;
use App\Actions\SettleExpiredPaymentRequests;
use App\Enums\BusinessStatus;
use App\Enums\FulfillmentStatus;
use App\Enums\MobileMoneyNetwork;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Business;
use App\Models\Customer;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Orders of the business the user is currently working in. Payment, fulfillment and cancellation
 * each have their own controller.
 */
final class OrderController extends Controller
{
    use ResolvesCurrentBusiness;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Order::class);

        $query = $this->currentBusiness()->orders()->with('customer:id,name,phone')->withCount('items')->getQuery();

        foreach (['status' => OrderStatus::class, 'payment_status' => PaymentStatus::class, 'fulfillment_status' => FulfillmentStatus::class] as $filter => $enum) {
            if ($request->filled($filter) && ($value = $enum::tryFrom($request->string($filter)->toString())) !== null) {
                $query->where($filter, $value);
            }
        }

        if ($request->filled('search')) {
            $this->searchOrders($query, $request->string('search')->trim()->toString());
        }

        $orders = $query->latest()
            ->paginate((int) $request->input('per_page', 10))
            ->withQueryString()
            ->through(fn (Order $order): array => [
                ...$order->only(['id', 'order_number', 'tracking_code', 'total', 'created_at']),
                'customer' => $order->customer?->only(['id', 'name', 'phone']),
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'fulfillment_status' => $order->fulfillment_status->value,
                'payment_method' => $order->payment_method->label(),
                'items_count' => $order->getAttribute('items_count'),
            ]);

        return Inertia::render('orders/index', [
            'orders' => $orders,
            'filters' => $request->only(['search', 'per_page', 'status', 'payment_status', 'fulfillment_status']),
            'statusOptions' => self::options(OrderStatus::cases()),
            'paymentStatusOptions' => self::options(PaymentStatus::cases()),
            'fulfillmentStatusOptions' => self::options(FulfillmentStatus::cases()),
        ]);
    }

    public function create(Request $request, ListOrderableProducts $listProducts): Response
    {
        $this->authorize('create', Order::class);

        $business = $this->currentBusiness();
        $this->ensureTakingOrders($business);

        return Inertia::render('orders/create', [
            'products' => $listProducts->handle($business),
            'paymentMethods' => PaymentMethod::channelOptions(),
            'onlinePayments' => [
                'available' => $business->acceptsOnlinePayments(),
                'can_set_up' => $request->user()->can('business:payouts'),
            ],
            'selectedCustomer' => $request->filled('customer')
                ? $business->customers()->find($request->string('customer')->toString())
                    ?->only(['id', 'name', 'phone', 'address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id', 'landmark'])
                : null,
            'customerResults' => Inertia::optional(fn (): array => $this->searchCustomers($request->string('customer_search')->trim()->toString())),
        ]);
    }

    public function store(StoreOrderRequest $request, CreateOrder $createOrder): RedirectResponse
    {
        $business = $this->currentBusiness();
        $this->ensureTakingOrders($business);

        $customer = $request->filled('customer_id')
            ? $business->customers()->findOrFail($request->string('customer_id')->toString())
            : $request->newCustomer();

        $order = $createOrder->handle(
            $business,
            $customer,
            $request->orderItems(),
            $request->orderDetails(),
            PaymentMethod::from($request->string('payment_method')->toString()),
            $request->boolean('already_paid'),
            $request->user(),
            couponCode: $request->input('coupon_code'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $order->payment_method === PaymentMethod::Online && ! $order->isPaid()
            ? __('Order #:number created. Send the customer the order link so they can pay.', ['number' => $order->order_number])
            : __('Order #:number created.', ['number' => $order->order_number])]);

        return to_route('orders.show', $order);
    }

    public function show(Request $request, Order $order, BuildOrderWhatsAppLink $whatsAppLink, SettleExpiredPaymentRequests $settleRequests): Response
    {
        $this->authorize('view', $order);

        $settleRequests->handle($order);

        $order->refresh()->load(['items', 'customer', 'creator:id,name', 'business:id,name,currency', 'coupon']);
        $canUpdate = $request->user()->can('update', $order);
        $isOpenAndUnpaid = ! $order->status->isFinal() && ! $order->isPaid();
        $waitingRequest = $isOpenAndUnpaid ? RequestOrderPayment::waitingOn($order) : null;

        return Inertia::render('orders/show', [
            'order' => [
                ...$order->only([
                    'id', 'order_number', 'tracking_code', 'subtotal', 'discount', 'coupon_discount', 'tax', 'total',
                    'delivery_address', 'delivery_city', 'delivery_region', 'delivery_country',
                    'delivery_latitude', 'delivery_longitude', 'delivery_mapbox_id', 'delivery_landmark', 'notes',
                    'expires_at', 'paid_at', 'completed_at', 'created_at',
                ]),
                'status' => $order->status->value,
                'payment_status' => $order->payment_status->value,
                'fulfillment_status' => $order->fulfillment_status->value,
                'payment_method' => $order->payment_method->label(),
                'source' => $order->source->label(),
                'created_by' => $order->creator?->name,
                'coupon' => $order->coupon === null ? null : [
                    'code' => $order->coupon->code,
                    'summary' => $order->coupon->summary($order->business->currency ?? 'GHS'),
                ],
                'customer' => $order->customer?->only(['id', 'name', 'phone', 'email']),
                'items' => $order->items->map(fn (OrderItem $item): array => $item->only([
                    'id', 'product_id', 'product_name', 'variation_name', 'quantity', 'unit_price', 'total',
                ])),
            ],
            'share' => [
                'url' => route('public-orders.show', $order->public_token),
                'whatsapp_url' => $whatsAppLink->handle($order),
            ],
            'payments' => $order->payments()->get()->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'reference' => $payment->reference,
                'status' => $payment->status->value,
                'status_label' => $payment->status->label(),
                'method' => $payment->method?->label(),
                'amount' => $payment->amount,
                'requires_refund' => $payment->requires_refund,
                'refund_reason' => $payment->metadata['refund_reason'] ?? null,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'created_at' => $payment->created_at?->toIso8601String(),
            ]),
            'paymentRequest' => [
                'phone' => $order->customer?->phone,
                'network' => $order->customer === null ? null : MobileMoneyNetwork::guessFromPhone($order->customer->phone)?->value,
                'networks' => MobileMoneyNetwork::options(),
                'approval_window_seconds' => RequestOrderPayment::APPROVAL_WINDOW_SECONDS,
                'test_mode' => str_starts_with((string) config('services.paystack.secret_key'), 'sk_test_'),
                'waiting' => $waitingRequest === null ? null : [
                    'phone' => $waitingRequest->metadata['payment_request']['phone'] ?? null,
                    'network' => MobileMoneyNetwork::tryFrom($waitingRequest->metadata['payment_request']['network'] ?? '')?->label(),
                    'sent_at' => $waitingRequest->created_at?->toIso8601String(),
                    'display_text' => $waitingRequest->metadata['display_text'] ?? null,
                ],
            ],
            'stockMovements' => $order->inventoryTransactions()
                ->with('variation:id,name,product_id', 'variation.product:id,name')
                ->orderBy('created_at')
                ->get()
                ->map(fn (InventoryTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'type' => $transaction->type->label(),
                    'quantity' => $transaction->quantity,
                    'product' => $transaction->variation->product->name,
                    'created_at' => $transaction->created_at->toIso8601String(),
                ]),
            'actions' => [
                'can_update' => $canUpdate,
                'can_confirm' => $canUpdate && $order->status === OrderStatus::Pending,
                'can_mark_paid' => $canUpdate && $isOpenAndUnpaid,
                'can_request_payment' => $canUpdate && $isOpenAndUnpaid && $waitingRequest === null && $this->currentBusiness()->acceptsOnlinePayments(),
                'can_mark_failed' => $canUpdate && $isOpenAndUnpaid && $order->payment_status !== PaymentStatus::Failed,
                'can_cancel' => $canUpdate && $order->canBeCancelled(),
                'can_edit_items' => $canUpdate && $isOpenAndUnpaid,
                'can_change_coupon' => $canUpdate && $isOpenAndUnpaid,
                'next_fulfillment_step' => $canUpdate && ($next = $order->nextFulfillmentStep()) !== null
                    ? ['value' => $next->value, 'label' => $next->label()]
                    : null,
            ],
        ]);
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $order->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Order updated.')]);

        return back();
    }

    /**
     * @param  list<OrderStatus|PaymentStatus|FulfillmentStatus>  $cases
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $cases): array
    {
        return array_map(fn ($case): array => ['value' => $case->value, 'label' => $case->label()], $cases);
    }

    /**
     * "#1001" finds that order number. Bare digits match an order number or part of a phone number;
     * anything else searches the customer's name.
     *
     * @param  Builder<Order>  $query
     */
    private function searchOrders(Builder $query, string $search): void
    {
        if (preg_match('/^[A-Za-z0-9]+-[A-Za-z]+-\d+$/', $search) === 1) {
            $query->where('tracking_code', AssignOrderTrackingCode::normalize($search));

            return;
        }

        if (str_starts_with($search, '#') && ctype_digit(mb_substr($search, 1))) {
            $query->where('order_number', (int) mb_substr($search, 1));

            return;
        }

        $digits = preg_replace('/\D+/', '', $search) ?? '';

        if ($digits !== '' && $digits === preg_replace('/[\s+\-()]/', '', $search)) {
            $query->where(fn (Builder $query): Builder => $query
                ->where('order_number', (int) $digits)
                ->orWhereHas('customer', fn (Builder $customer): Builder => $customer->where('phone', 'like', '%'.mb_ltrim($digits, '0').'%')));

            return;
        }

        $like = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $query->whereHas('customer', fn (Builder $customer): Builder => $customer->where('name', $like, "%{$search}%"));
    }

    /**
     * @return list<array{id: string, name: string, phone: string, address: string|null, city: string|null, region: string|null, landmark: string|null}>
     */
    private function searchCustomers(string $search): array
    {
        if (mb_strlen($search) < 2) {
            return [];
        }

        $like = Customer::query()->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $digits = preg_replace('/\D+/', '', $search) ?? '';

        return $this->currentBusiness()->customers()
            ->where(fn (Builder $query): Builder => $query
                ->where('name', $like, "%{$search}%")
                ->when(mb_strlen($digits) >= 3, fn (Builder $query): Builder => $query->orWhere('phone', 'like', '%'.mb_ltrim($digits, '0').'%')))
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'phone', 'address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id', 'landmark'])
            ->map(fn (Customer $customer): array => $customer->only(['id', 'name', 'phone', 'address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id', 'landmark']))
            ->all();
    }

    /**
     * A business still being reviewed can prepare its catalogue but cannot take orders yet.
     *
     * @throws InvalidOrderTransition
     */
    private function ensureTakingOrders(Business $business): void
    {
        throw_unless(
            $business->status === BusinessStatus::Active,
            InvalidOrderTransition::class,
            __('Your business can take orders once it has been approved.'),
        );
    }
}
