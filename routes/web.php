<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\BusinessApprovalController;
use App\Http\Controllers\Admin\BusinessChangeRequestController;
use App\Http\Controllers\Admin\BusinessInvitationController as AdminBusinessInvitationController;
use App\Http\Controllers\Admin\BusinessOnboardingController;
use App\Http\Controllers\Admin\BusinessOwnerController;
use App\Http\Controllers\Admin\BusinessRejectionController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PaymentEventController;
use App\Http\Controllers\Admin\ResendBusinessInvitationController;
use App\Http\Controllers\BusinessInvitationController;
use App\Http\Controllers\BusinessUserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckOrderCouponController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\InventoryTransactionController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\InvitationRegistrationController;
use App\Http\Controllers\Onboarding\ApplicationDetailsController;
use App\Http\Controllers\Onboarding\ApplicationPaymentController;
use App\Http\Controllers\Onboarding\ApplicationProductController;
use App\Http\Controllers\Onboarding\ApplicationStoreController;
use App\Http\Controllers\Onboarding\ApplicationSubmissionController;
use App\Http\Controllers\Onboarding\BusinessApplicationController;
use App\Http\Controllers\OrderCancellationController;
use App\Http\Controllers\OrderConfirmationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderCouponController;
use App\Http\Controllers\OrderFulfillmentController;
use App\Http\Controllers\OrderItemController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentRefundController;
use App\Http\Controllers\PendingInvitationAcceptanceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductStockController;
use App\Http\Controllers\ResendTeamInvitationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\Storefront\PaystackCallbackController;
use App\Http\Controllers\Storefront\PublicOrderController;
use App\Http\Controllers\Storefront\PublicOrderCouponController;
use App\Http\Controllers\Storefront\PublicOrderDeliveryController;
use App\Http\Controllers\Storefront\PublicOrderPaymentController;
use App\Http\Controllers\Storefront\ShopDirectoryController;
use App\Http\Controllers\Storefront\StorefrontController;
use App\Http\Controllers\Storefront\StorefrontOrderController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Webhooks\PaystackWebhookController;
use App\Http\Middleware\EnsureBusinessOnboarded;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::inertia('dashboard', 'dashboard')->middleware(EnsureBusinessOnboarded::class)->name('dashboard');

    Route::prefix('onboarding')->name('onboarding.')->group(function (): void {
        Route::get('/', [BusinessApplicationController::class, 'show'])->name('show');
        Route::post('/', [BusinessApplicationController::class, 'store'])->name('start');
        Route::get('details', [ApplicationDetailsController::class, 'edit'])->name('details.edit');
        Route::put('details', [ApplicationDetailsController::class, 'update'])->name('details.update');
        Route::get('store', [ApplicationStoreController::class, 'edit'])->name('storefront.edit');
        Route::put('store', [ApplicationStoreController::class, 'update'])->name('storefront.update');
        Route::post('store/products', [ApplicationProductController::class, 'store'])->name('products.store');
        Route::get('payment', [ApplicationPaymentController::class, 'edit'])->name('payment.edit');
        Route::put('payment', [ApplicationPaymentController::class, 'update'])->middleware('throttle:10,1')->name('payment.update');
        Route::get('review', [ApplicationSubmissionController::class, 'create'])->name('review');
        Route::post('submit', [ApplicationSubmissionController::class, 'store'])->name('submit');
    });

    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{category:id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category:id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::resource('products', ProductController::class)->except(['show']);
    Route::post('products/{product}/stock', [ProductStockController::class, 'store'])->name('products.stock.store');

    Route::get('inventory', [InventoryTransactionController::class, 'index'])->name('inventory.index');

    Route::resource('customers', CustomerController::class)->except(['create', 'edit']);

    Route::resource('orders', OrderController::class)->except(['edit', 'destroy']);
    Route::get('orders/{order}/items/edit', [OrderItemController::class, 'edit'])->name('orders.items.edit');
    Route::put('orders/{order}/items', [OrderItemController::class, 'update'])->name('orders.items.update');
    Route::post('orders/coupon-check', CheckOrderCouponController::class)
        ->middleware('throttle:30,1')
        ->name('orders.coupon-check');
    Route::post('orders/{order}/coupon', [OrderCouponController::class, 'store'])->name('orders.coupon.store');
    Route::delete('orders/{order}/coupon', [OrderCouponController::class, 'destroy'])->name('orders.coupon.destroy');
    Route::put('orders/{order}/payment', [OrderPaymentController::class, 'update'])->name('orders.payment.update');
    Route::put('orders/{order}/fulfillment', [OrderFulfillmentController::class, 'update'])->name('orders.fulfillment.update');
    Route::post('orders/{order}/cancellation', [OrderCancellationController::class, 'store'])->name('orders.cancellation.store');
    Route::post('orders/{order}/confirmation', [OrderConfirmationController::class, 'store'])->name('orders.confirmation.store');

    Route::resource('coupons', CouponController::class)->except(['create', 'edit']);

    Route::resource('payments', PaymentController::class)->only(['index', 'show']);
    Route::post('payments/{payment}/refund', [PaymentRefundController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('payments.refund.store');

    Route::prefix('team')->name('team.')->group(function (): void {
        Route::resource('members', BusinessUserController::class)
            ->only(['index', 'update', 'destroy'])
            ->parameters(['members' => 'membership']);
        Route::resource('invitations', TeamInvitationController::class)->only(['store', 'destroy']);
        Route::post('invitations/{invitation}/resend', ResendTeamInvitationController::class)->name('invitations.resend');
    });

    Route::post('invitations/pending/{invitation}/accept', [PendingInvitationAcceptanceController::class, 'store'])
        ->name('invitations.pending.accept');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('businesses', BusinessOnboardingController::class)->except(['destroy']);
        Route::resource('payments', AdminPaymentController::class)->only(['index', 'show']);
        Route::get('payment-events', [PaymentEventController::class, 'index'])->name('payment-events.index');

        Route::scopeBindings()->group(function (): void {
            Route::post('businesses/{business}/invitations/{invitation}/resend', ResendBusinessInvitationController::class)
                ->name('businesses.invitations.resend');
            Route::delete('businesses/{business}/invitations/{invitation}', [AdminBusinessInvitationController::class, 'destroy'])
                ->name('businesses.invitations.revoke');
        });

        Route::put('businesses/{business}/owner', [BusinessOwnerController::class, 'update'])
            ->name('businesses.owner.update');
        Route::post('businesses/{business}/approval', [BusinessApprovalController::class, 'store'])
            ->name('businesses.approval.store');
        Route::post('businesses/{business}/changes-request', [BusinessChangeRequestController::class, 'store'])
            ->name('businesses.changes-request.store');
        Route::post('businesses/{business}/rejection', [BusinessRejectionController::class, 'store'])
            ->name('businesses.rejection.store');
    });
});

Route::get('shops', [ShopDirectoryController::class, 'index'])->middleware('throttle:60,1')->name('shops.index');

Route::middleware('throttle:60,1')->prefix('s/{business:slug}')->name('storefront.')->group(function (): void {
    Route::get('/', [StorefrontController::class, 'show'])->name('show');
    Route::post('orders', [StorefrontOrderController::class, 'store'])->middleware('throttle:10,1')->name('orders.store');
});

Route::middleware('throttle:60,1')->prefix('o/{order:public_token}')->name('public-orders.')->group(function (): void {
    Route::get('/', [PublicOrderController::class, 'show'])->name('show');
    Route::put('delivery', [PublicOrderDeliveryController::class, 'update'])->middleware('throttle:10,1')->name('delivery.update');
    // Tight limits: codes are short and guessable, so trying many must be slow.
    Route::post('coupon', [PublicOrderCouponController::class, 'store'])->middleware('throttle:5,1')->name('coupon.store');
    Route::delete('coupon', [PublicOrderCouponController::class, 'destroy'])->middleware('throttle:10,1')->name('coupon.destroy');
    Route::post('payments', [PublicOrderPaymentController::class, 'store'])->middleware('throttle:10,1')->name('payments.store');
    Route::get('payments/callback', PaystackCallbackController::class)->name('payments.callback');
});

Route::post('webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');

Route::middleware('throttle:20,1')->prefix('invitations/{token}')->name('invitations.')->group(function (): void {
    Route::get('/', [BusinessInvitationController::class, 'show'])->name('show');
    Route::post('accept', [InvitationAcceptanceController::class, 'store'])->middleware('auth')->name('accept');
    Route::post('register', [InvitationRegistrationController::class, 'store'])->middleware('guest')->name('register');
});

require __DIR__.'/settings.php';
