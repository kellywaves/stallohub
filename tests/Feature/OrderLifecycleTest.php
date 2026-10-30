<?php

declare(strict_types=1);

use App\Actions\AdvanceFulfillment;
use App\Actions\CancelOrder;
use App\Actions\ConfirmOrder;
use App\Actions\CreateOrder;
use App\Actions\ExpireOrder;
use App\Actions\MarkOrderPaid;
use App\Actions\MarkOrderPaymentFailed;
use App\Actions\RecordInventoryTransaction;
use App\Enums\FulfillmentStatus;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Notifications\OrderPaymentReceived;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->business = Business::factory()->create(['country' => 'GH']);
    $this->product = Product::factory()->tracked()->for($this->business)->create(['name' => 'Kente Shirt', 'price' => '150.00']);
    $this->variation = $this->product->variations()->sole();
    app(RecordInventoryTransaction::class)->handle($this->variation, InventoryTransactionType::Purchase, 5);
});

function placeOrder(Business $business, ProductVariation $variation, int $quantity = 2, PaymentMethod $method = PaymentMethod::MobileMoney, array $details = [], bool $alreadyPaid = false): Order
{
    return app(CreateOrder::class)->handle(
        $business,
        ['name' => 'Ama Mensah', 'phone' => '024 123 4567', 'address' => '12 Oxford St', 'city' => 'Accra'],
        [['product_variation_id' => $variation->id, 'quantity' => $quantity]],
        $details,
        $method,
        $alreadyPaid,
    );
}

/**
 * Moves the order one fulfillment step at a time until it reaches the given step.
 */
function advanceTo(Order $order, FulfillmentStatus $target): void
{
    while ($order->fulfillment_status !== $target) {
        app(AdvanceFulfillment::class)->handle($order, $order->fulfillment_status->next());
    }
}

/**
 * @return list<array{0: string, 1: int}>
 */
function ledgerFor(Order $order): array
{
    return $order->inventoryTransactions()->orderBy('created_at')->orderBy('id')->get()
        ->map(fn ($transaction): array => [$transaction->type->value, $transaction->quantity])
        ->all();
}

test('an order starts pending, reserves stock and expires in 24 hours if untouched', function (): void {
    $this->freezeSecond();

    $order = placeOrder($this->business, $this->variation);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(PaymentStatus::Pending)
        ->and($order->fulfillment_status)->toBe(FulfillmentStatus::Unfulfilled)
        ->and($order->expires_at->equalTo(now()->addDay()))->toBeTrue()
        ->and($this->variation->refresh()->stock_quantity)->toBe(3)
        ->and(ledgerFor($order))->toBe([['reservation', -2]]);
});

test('the payment method does not change how an order starts', function (PaymentMethod $method): void {
    $order = placeOrder($this->business, $this->variation, method: $method);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_method)->toBe($method)
        ->and($order->expires_at)->not->toBeNull();
})->with(PaymentMethod::cases());

test('items and totals are snapshotted and survive later price changes', function (): void {
    $order = placeOrder($this->business, $this->variation, 2, details: ['discount' => '15.50', 'tax' => '2.25']);

    $this->product->update(['price' => '180.00', 'name' => 'Renamed']);
    $item = $order->items()->sole();

    expect($item->product_name)->toBe('Kente Shirt')
        ->and($item->variation_name)->toBeNull()
        ->and($item->unit_price)->toBe('150.00')
        ->and($item->total)->toBe('300.00')
        ->and($order->subtotal)->toBe('300.00')
        ->and($order->total)->toBe('286.75');
});

test('the customer is found by phone and delivery details default to theirs', function (): void {
    $first = placeOrder($this->business, $this->variation, 1);
    $second = app(CreateOrder::class)->handle(
        $this->business,
        ['name' => 'Different Name', 'phone' => '+233241234567'],
        [['product_variation_id' => $this->variation->id, 'quantity' => 1]],
        [],
        PaymentMethod::Cash,
    );

    expect($second->customer_id)->toBe($first->customer_id)
        ->and(Customer::query()->sole()->name)->toBe('Ama Mensah')
        ->and($second->delivery_address)->toBe('12 Oxford St')
        ->and($second->delivery_city)->toBe('Accra');
});

test('order numbers count up per business from 1001', function (): void {
    $otherBusiness = Business::factory()->create();
    $otherVariation = Product::factory()->for($otherBusiness)->create()->variations()->sole();

    $first = placeOrder($this->business, $this->variation, 1);
    $second = placeOrder($this->business, $this->variation, 1);
    $other = placeOrder($otherBusiness, $otherVariation, 1);

    expect([$first->order_number, $second->order_number, $other->order_number])->toBe([1001, 1002, 1001]);
});

test('not enough tracked stock rejects the whole order', function (): void {
    expect(fn () => placeOrder($this->business, $this->variation, 6))
        ->toThrow(ValidationException::class);

    expect(Order::query()->exists())->toBeFalse()
        ->and($this->variation->refresh()->stock_quantity)->toBe(5);
});

test('inactive products and other businesses products cannot be ordered', function (Closure $makeVariation): void {
    expect(fn () => placeOrder($this->business, $makeVariation($this->business, $this->product)))
        ->toThrow(ValidationException::class);

    expect(Order::query()->exists())->toBeFalse();
})->with([
    'inactive product' => fn (Business $business): ProductVariation => Product::factory()->inactive()->for($business)->create()->variations()->sole(),
    'inactive option' => function (Business $business, Product $product): ProductVariation {
        $product->variations()->sole()->update(['status' => false]);

        return $product->variations()->sole();
    },
    'another business' => fn (): ProductVariation => Product::factory()->create()->variations()->sole(),
]);

test('a discount larger than the order is refused', function (): void {
    expect(fn () => placeOrder($this->business, $this->variation, 1, details: ['discount' => '151.00']))
        ->toThrow(ValidationException::class);
});

test('paying a prepaid order confirms it and stops expiry', function (): void {
    $order = placeOrder($this->business, $this->variation);

    app(MarkOrderPaid::class)->handle($order);

    expect($order->status)->toBe(OrderStatus::Confirmed)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->expires_at)->toBeNull();
});

test('a paid order completes when it is delivered and its reservation becomes a sale', function (): void {
    $order = placeOrder($this->business, $this->variation, 2, PaymentMethod::Cash);

    app(MarkOrderPaid::class)->handle($order);
    advanceTo($order, FulfillmentStatus::OutForDelivery);

    expect($order->status)->toBe(OrderStatus::Confirmed);

    advanceTo($order, FulfillmentStatus::Delivered);

    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->completed_at)->not->toBeNull()
        ->and($this->variation->refresh()->stock_quantity)->toBe(3)
        ->and(ledgerFor($order))->toBe([['reservation', -2], ['release', 2], ['sale', -2]]);
});

test('an order created as already paid is confirmed and paid', function (): void {
    $order = placeOrder($this->business, $this->variation, alreadyPaid: true);

    expect($order->status)->toBe(OrderStatus::Confirmed)
        ->and($order->payment_status)->toBe(PaymentStatus::Paid)
        ->and($order->expires_at)->toBeNull();
});

test('a failed payment keeps the order open', function (): void {
    $order = placeOrder($this->business, $this->variation);

    app(MarkOrderPaymentFailed::class)->handle($order);

    expect($order->status)->toBe(OrderStatus::Pending)
        ->and($order->payment_status)->toBe(PaymentStatus::Failed);

    app(MarkOrderPaid::class)->handle($order);

    expect($order->payment_status)->toBe(PaymentStatus::Paid);
});

test('an order cannot be paid twice', function (): void {
    $order = placeOrder($this->business, $this->variation, alreadyPaid: true);

    expect(fn () => app(MarkOrderPaid::class)->handle($order))->toThrow(InvalidOrderTransition::class);
});

test('fulfillment moves one step at a time', function (): void {
    $order = placeOrder($this->business, $this->variation, alreadyPaid: true);

    expect(fn () => app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Ready))
        ->toThrow(InvalidOrderTransition::class, 'This order must be marked preparing first.');

    app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Preparing);

    expect(fn () => app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Preparing))
        ->toThrow(InvalidOrderTransition::class, 'This order must be marked ready first.');
    expect(fn () => app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Delivered))
        ->toThrow(InvalidOrderTransition::class);

    advanceTo($order, FulfillmentStatus::Delivered);

    expect($order->fulfillment_status)->toBe(FulfillmentStatus::Delivered)
        ->and(fn () => app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Delivered))
        ->toThrow(InvalidOrderTransition::class, 'This order is already completed.');
});

test('fulfillment is blocked until the order is paid or confirmed', function (Closure $prepare): void {
    $order = placeOrder($this->business, $this->variation);
    $prepare($order);

    expect($order->nextFulfillmentStep())->toBeNull()
        ->and(fn () => app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Preparing))
        ->toThrow(InvalidOrderTransition::class, 'Confirm this order or mark it as paid before preparing it.');

    expect($order->refresh()->fulfillment_status)->toBe(FulfillmentStatus::Unfulfilled);

    app(MarkOrderPaid::class)->handle($order);
    app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Preparing);

    expect($order->fulfillment_status)->toBe(FulfillmentStatus::Preparing);
})->with([
    'payment pending' => fn (Order $order) => null,
    'payment failed' => fn (Order $order) => app(MarkOrderPaymentFailed::class)->handle($order),
]);

test('the merchant confirms a pay on delivery order, which stops expiry and completes once delivered and paid', function (): void {
    $order = placeOrder($this->business, $this->variation, 2, PaymentMethod::Cash);

    app(ConfirmOrder::class)->handle($order);

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($order->expires_at)->toBeNull()
        ->and($order->isPaid())->toBeFalse();

    $this->travel(Order::UNTOUCHED_HOLD_HOURS + 1)->hours();
    expect(app(ExpireOrder::class)->handle($order))->toBeFalse();

    advanceTo($order, FulfillmentStatus::Delivered);

    expect($order->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($order->fulfillment_status)->toBe(FulfillmentStatus::Delivered);

    app(MarkOrderPaid::class)->handle($order);

    expect($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($this->variation->refresh()->stock_quantity)->toBe(3)
        ->and(ledgerFor($order))->toBe([['reservation', -2], ['release', 2], ['sale', -2]]);
});

test('only pending orders can be confirmed', function (Closure $prepare): void {
    $order = placeOrder($this->business, $this->variation);
    $prepare($order);

    expect(fn () => app(ConfirmOrder::class)->handle($order))
        ->toThrow(InvalidOrderTransition::class, 'Only pending orders can be confirmed.');
})->with([
    'already confirmed' => fn (Order $order) => app(ConfirmOrder::class)->handle($order),
    'paid' => fn (Order $order) => app(MarkOrderPaid::class)->handle($order),
    'cancelled' => fn (Order $order) => app(CancelOrder::class)->handle($order),
]);

test('closed orders cannot move in fulfillment', function (): void {
    $order = placeOrder($this->business, $this->variation);
    app(CancelOrder::class)->handle($order);

    expect(fn () => app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Preparing))
        ->toThrow(InvalidOrderTransition::class, 'already cancelled');
});

test('cancelling an unpaid order releases its stock', function (): void {
    $order = placeOrder($this->business, $this->variation, 2);

    app(CancelOrder::class)->handle($order);

    expect($order->status)->toBe(OrderStatus::Cancelled)
        ->and($this->variation->refresh()->stock_quantity)->toBe(5)
        ->and(ledgerFor($order))->toBe([['reservation', -2], ['release', 2]]);
});

test('paid orders and closed orders cannot be cancelled', function (Closure $prepare, string $message, int $expectedStock): void {
    $order = placeOrder($this->business, $this->variation, 2);
    $prepare($order);

    expect(fn () => app(CancelOrder::class)->handle($order))->toThrow(InvalidOrderTransition::class, $message);

    expect($this->variation->refresh()->stock_quantity)->toBe($expectedStock);
})->with([
    'paid' => [fn (Order $order) => app(MarkOrderPaid::class)->handle($order), 'Paid orders cannot be cancelled.', 3],
    'already cancelled, released only once' => [fn (Order $order) => app(CancelOrder::class)->handle($order), 'already cancelled', 5],
]);

test('an untouched unpaid order expires once and releases its stock', function (): void {
    $order = placeOrder($this->business, $this->variation, 2);
    $this->travel(Order::UNTOUCHED_HOLD_HOURS + 1)->hours();

    expect(app(ExpireOrder::class)->handle($order))->toBeTrue()
        ->and(app(ExpireOrder::class)->handle($order))->toBeFalse();

    expect($order->status)->toBe(OrderStatus::Expired)
        ->and($this->variation->refresh()->stock_quantity)->toBe(5)
        ->and(ledgerFor($order))->toBe([['reservation', -2], ['release', 2]]);
});

test('orders that are not due are never expired', function (Closure $makeOrder): void {
    $order = $makeOrder($this->business, $this->variation);
    $this->travel(Order::UNTOUCHED_HOLD_HOURS + 1)->hours();

    expect(app(ExpireOrder::class)->handle($order))->toBeFalse()
        ->and($order->refresh()->status)->not->toBe(OrderStatus::Expired);
})->with([
    'paid and being prepared' => function (Business $business, ProductVariation $variation): Order {
        $order = placeOrder($business, $variation, alreadyPaid: true);
        app(AdvanceFulfillment::class)->handle($order, FulfillmentStatus::Preparing);

        return $order;
    },
    'paid' => fn (Business $business, ProductVariation $variation): Order => placeOrder($business, $variation, alreadyPaid: true),
]);

test('a completed sale is not blocked by stock that went negative before tracking was switched on', function (): void {
    $untracked = Product::factory()->for($this->business)->create(['track_stock' => false]);
    $variation = $untracked->variations()->sole();
    $order = placeOrder($this->business, $variation, 2, alreadyPaid: true);
    $untracked->update(['track_stock' => true]);

    advanceTo($order, FulfillmentStatus::Delivered);

    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($variation->refresh()->stock_quantity)->toBe(-2);
});

test('cash collected on delivery texts the customer a receipt', function (): void {
    $order = placeOrder($this->business, $this->variation, method: PaymentMethod::Cash);
    Notification::fake();

    app(MarkOrderPaid::class)->handle($order);

    Notification::assertSentOnDemandTimes(OrderPaymentReceived::class, 1);
});
