<?php

declare(strict_types=1);

use App\Actions\CreateOrder;
use App\Actions\RecordInventoryTransaction;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Business;
use App\Models\Order;
use App\Models\Product;

test('the expire command expires only overdue unpaid orders', function (): void {
    $business = Business::factory()->create();
    $variation = Product::factory()->tracked()->for($business)->create()->variations()->sole();
    app(RecordInventoryTransaction::class)->handle($variation, InventoryTransactionType::Purchase, 10);

    $place = fn (PaymentMethod $method, bool $paid = false): Order => app(CreateOrder::class)->handle(
        $business,
        ['name' => 'Ama', 'phone' => '0241234567'],
        [['product_variation_id' => $variation->id, 'quantity' => 2]],
        [],
        $method,
        $paid,
    );

    $overdue = $place(PaymentMethod::MobileMoney);
    $paid = $place(PaymentMethod::BankTransfer, paid: true);

    $this->travel(Order::UNTOUCHED_HOLD_HOURS + 1)->hours();
    $fresh = $place(PaymentMethod::MobileMoney);

    $this->artisan('orders:expire')->expectsOutputToContain('Expired 1 order.')->assertSuccessful();

    expect($overdue->refresh()->status)->toBe(OrderStatus::Expired)
        ->and($paid->refresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($fresh->refresh()->status)->toBe(OrderStatus::Pending)
        ->and($variation->refresh()->stock_quantity)->toBe(6);
});
