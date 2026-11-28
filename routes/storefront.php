<?php

declare(strict_types=1);

/*
 * Public, customer-facing routes: the shop map, each business's store, order links, Moolre's
 * callbacks and invitation links. None need an account; tokens and slugs identify what is shown.
 */

use App\Http\Controllers\BusinessInvitationController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\InvitationRegistrationController;
use App\Http\Controllers\Storefront\OnlinePaymentReturnController;
use App\Http\Controllers\Storefront\OrderReceiptController;
use App\Http\Controllers\Storefront\OrderReceiptProblemController;
use App\Http\Controllers\Storefront\OrderTrackingController;
use App\Http\Controllers\Storefront\PublicOrderController;
use App\Http\Controllers\Storefront\PublicOrderCouponController;
use App\Http\Controllers\Storefront\PublicOrderDeliveryController;
use App\Http\Controllers\Storefront\PublicOrderPaymentController;
use App\Http\Controllers\Storefront\ShopDirectoryController;
use App\Http\Controllers\Storefront\StorefrontController;
use App\Http\Controllers\Storefront\StorefrontCouponCheckController;
use App\Http\Controllers\Storefront\StorefrontOrderController;
use App\Http\Controllers\Webhooks\MoolreWebhookController;
use App\Http\Controllers\Webhooks\PaystackWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('shops', [ShopDirectoryController::class, 'index'])->middleware('throttle:60,1')->name('shops.index');

// Tracking codes are sequential per shop, so looking them up must be slow.
Route::get('track', [OrderTrackingController::class, 'show'])->middleware('throttle:10,1')->name('order-tracking.show');

Route::middleware('throttle:60,1')->prefix('s/{business:slug}')->name('storefront.')->group(function (): void {
    Route::get('/', [StorefrontController::class, 'show'])->name('show');
    Route::post('orders', [StorefrontOrderController::class, 'store'])->middleware('throttle:10,1')->name('orders.store');

    Route::post('coupon-check', StorefrontCouponCheckController::class)->middleware('throttle:5,1')->name('coupon-check');
});

Route::middleware('throttle:60,1')->prefix('o/{order:public_token}')->name('public-orders.')->group(function (): void {
    Route::get('/', [PublicOrderController::class, 'show'])->name('show');
    Route::put('delivery', [PublicOrderDeliveryController::class, 'update'])->middleware('throttle:10,1')->name('delivery.update');
    Route::post('receipt', [OrderReceiptController::class, 'store'])->middleware('throttle:10,1')->name('receipt.store');
    Route::post('receipt/problem', [OrderReceiptProblemController::class, 'store'])->middleware('throttle:5,1')->name('receipt.problem');

    Route::post('coupon', [PublicOrderCouponController::class, 'store'])->middleware('throttle:5,1')->name('coupon.store');
    Route::delete('coupon', [PublicOrderCouponController::class, 'destroy'])->middleware('throttle:10,1')->name('coupon.destroy');
    Route::post('payments', [PublicOrderPaymentController::class, 'store'])->middleware('throttle:10,1')->name('payments.store');
    Route::get('payments/return', OnlinePaymentReturnController::class)->name('payments.return');
});

Route::post('webhooks/moolre', MoolreWebhookController::class)->name('webhooks.moolre');
Route::post('webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');

Route::middleware('throttle:20,1')->prefix('invitations/{token}')->name('invitations.')->group(function (): void {
    Route::get('/', [BusinessInvitationController::class, 'show'])->name('show');
    Route::post('accept', [InvitationAcceptanceController::class, 'store'])->middleware('auth')->name('accept');
    Route::post('register', [InvitationRegistrationController::class, 'store'])->middleware('guest')->name('register');
});
