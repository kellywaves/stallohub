<?php

declare(strict_types=1);

/*
 * Platform administration, for super-admins only: users and roles, business onboarding and
 * review, and payments across every business. Access is checked by the controllers and policies.
 */

use App\Http\Controllers\Admin\BroadcastCancellationController as AdminBroadcastCancellationController;
use App\Http\Controllers\Admin\BroadcastController as AdminBroadcastController;
use App\Http\Controllers\Admin\BusinessApprovalController;
use App\Http\Controllers\Admin\BusinessChangeRequestController;
use App\Http\Controllers\Admin\BusinessInvitationController as AdminBusinessInvitationController;
use App\Http\Controllers\Admin\BusinessOnboardingController;
use App\Http\Controllers\Admin\BusinessOwnerController;
use App\Http\Controllers\Admin\BusinessRejectionController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\OrderPayoutCheckController;
use App\Http\Controllers\Admin\OrderPayoutController;
use App\Http\Controllers\Admin\OrderPayoutFailureController;
use App\Http\Controllers\Admin\OrderPayoutManualPaymentController;
use App\Http\Controllers\Admin\OrderPayoutRefundController;
use App\Http\Controllers\Admin\OrderPayoutRefundOutcomeController;
use App\Http\Controllers\Admin\OrderPayoutReleaseController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PaymentEventController;
use App\Http\Controllers\Admin\PaymentRefundController as AdminPaymentRefundController;
use App\Http\Controllers\Admin\PayoutRequestController as AdminPayoutRequestController;
use App\Http\Controllers\Admin\ResendBusinessInvitationController;
use App\Http\Controllers\Admin\SenderIdApplicationController;
use App\Http\Controllers\Admin\SmsCreditTopUpController;
use App\Http\Controllers\Admin\SubscriptionPaymentController;
use App\Http\Controllers\Admin\SubscriptionPaymentIndexController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserImpersonationController;
use App\Http\Controllers\Users\ActivateUserController;
use App\Http\Controllers\Users\BanUserController;
use App\Http\Controllers\Users\DeactivateUserController;
use App\Http\Controllers\Users\SuspendUserController;
use App\Http\Controllers\Users\UserStatusHistoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'phone.verified'])->group(function (): void {
    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('users/{user}/impersonate', [UserImpersonationController::class, 'store'])->name('impersonation.start');
    Route::patch('users/{user}/activate', ActivateUserController::class)->name('users.activate');
    Route::patch('users/{user}/suspend', SuspendUserController::class)->name('users.suspend');
    Route::patch('users/{user}/ban', BanUserController::class)->name('users.ban');
    Route::patch('users/{user}/deactivate', DeactivateUserController::class)->name('users.deactivate');
    Route::get('users/{user}/status-history', [UserStatusHistoryController::class, 'index'])->name('users.status-history.index');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('businesses', BusinessOnboardingController::class)->except(['destroy']);
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::resource('payments', AdminPaymentController::class)->only(['index', 'show']);
        Route::get('subscription-payments', SubscriptionPaymentIndexController::class)->name('subscription-payments.index');
        Route::get('sender-ids', [SenderIdApplicationController::class, 'index'])->name('sender-ids.index');
        Route::resource('broadcasts', AdminBroadcastController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('broadcasts/{broadcast}/cancel', [AdminBroadcastCancellationController::class, 'store'])->name('broadcasts.cancel');
        Route::patch('sender-ids/{senderIdApplication}', [SenderIdApplicationController::class, 'update'])->name('sender-ids.update');
        Route::post('payments/{payment}/refund', [AdminPaymentRefundController::class, 'store'])->name('payments.refund.store');
        Route::get('payment-events', [PaymentEventController::class, 'index'])->name('payment-events.index');
        Route::resource('payout-requests', AdminPayoutRequestController::class)->only(['index', 'update']);
        Route::get('order-payouts', [OrderPayoutController::class, 'index'])->name('order-payouts.index');
        Route::post('order-payouts/{orderPayout}/release', [OrderPayoutReleaseController::class, 'store'])->name('order-payouts.release');
        Route::post('order-payouts/{orderPayout}/refund', [OrderPayoutRefundController::class, 'store'])->name('order-payouts.refund');
        Route::post('order-payouts/{orderPayout}/paid', [OrderPayoutManualPaymentController::class, 'store'])->name('order-payouts.paid');
        Route::post('order-payouts/{orderPayout}/check', [OrderPayoutCheckController::class, 'store'])->name('order-payouts.check');
        Route::post('order-payouts/{orderPayout}/failed', [OrderPayoutFailureController::class, 'store'])->name('order-payouts.failed');
        Route::post('order-payouts/{orderPayout}/refund-outcome', [OrderPayoutRefundOutcomeController::class, 'store'])->name('order-payouts.refund-outcome');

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
        Route::post('businesses/{business}/subscription-payments', [SubscriptionPaymentController::class, 'store'])
            ->name('businesses.subscription-payments.store');
        Route::post('businesses/{business}/sms-credits', [SmsCreditTopUpController::class, 'store'])
            ->name('businesses.sms-credits.store');
    });
});

Route::post('impersonation/leave', [UserImpersonationController::class, 'destroy'])
    ->middleware('auth')
    ->name('impersonation.leave');
