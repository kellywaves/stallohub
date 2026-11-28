<?php

declare(strict_types=1);

/*
 * Pages for members working inside a business: catalogue, orders, customers, payments and team.
 * Access is checked per business by the controllers, policies and permission middleware.
 */

use App\Http\Controllers\BroadcastCancellationController;
use App\Http\Controllers\BroadcastController;
use App\Http\Controllers\BroadcastEstimateController;
use App\Http\Controllers\BusinessUserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckOrderCouponController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InventoryTransactionController;
use App\Http\Controllers\OrderCancellationController;
use App\Http\Controllers\OrderConfirmationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderCouponController;
use App\Http\Controllers\OrderFulfillmentController;
use App\Http\Controllers\OrderItemController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\OrderPaymentRequestController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductStockController;
use App\Http\Controllers\ResendTeamInvitationController;
use App\Http\Controllers\TeamInvitationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'phone.verified'])->group(function (): void {
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{category:id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category:id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::resource('products', ProductController::class)->except(['show']);
    Route::post('products/{product}/stock', [ProductStockController::class, 'store'])->name('products.stock.store');

    Route::get('inventory', [InventoryTransactionController::class, 'index'])->name('inventory.index');

    Route::resource('customers', CustomerController::class)->except(['create', 'edit']);

    Route::post('broadcasts/estimate', BroadcastEstimateController::class)
        ->middleware('throttle:30,1')
        ->name('broadcasts.estimate');
    Route::resource('broadcasts', BroadcastController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('broadcasts/{broadcast}/cancel', [BroadcastCancellationController::class, 'store'])->name('broadcasts.cancel');

    Route::resource('orders', OrderController::class)->except(['edit', 'destroy']);
    Route::get('orders/{order}/items/edit', [OrderItemController::class, 'edit'])->name('orders.items.edit');
    Route::put('orders/{order}/items', [OrderItemController::class, 'update'])->name('orders.items.update');
    Route::post('orders/coupon-check', CheckOrderCouponController::class)
        ->middleware('throttle:30,1')
        ->name('orders.coupon-check');
    Route::post('orders/{order}/coupon', [OrderCouponController::class, 'store'])->name('orders.coupon.store');
    Route::delete('orders/{order}/coupon', [OrderCouponController::class, 'destroy'])->name('orders.coupon.destroy');
    Route::put('orders/{order}/payment', [OrderPaymentController::class, 'update'])->name('orders.payment.update');
    Route::post('orders/{order}/payment-request', [OrderPaymentRequestController::class, 'store'])->name('orders.payment-request.store');
    Route::put('orders/{order}/fulfillment', [OrderFulfillmentController::class, 'update'])->name('orders.fulfillment.update');
    Route::post('orders/{order}/cancellation', [OrderCancellationController::class, 'store'])->name('orders.cancellation.store');
    Route::post('orders/{order}/confirmation', [OrderConfirmationController::class, 'store'])->name('orders.confirmation.store');

    Route::resource('coupons', CouponController::class)->except(['create', 'edit']);

    Route::resource('payments', PaymentController::class)->only(['index', 'show']);

    Route::prefix('team')->name('team.')->group(function (): void {
        Route::resource('members', BusinessUserController::class)
            ->only(['index', 'update', 'destroy'])
            ->parameters(['members' => 'membership']);
        Route::resource('invitations', TeamInvitationController::class)->only(['store', 'destroy']);
        Route::post('invitations/{invitation}/resend', ResendTeamInvitationController::class)->name('invitations.resend');
    });
});
