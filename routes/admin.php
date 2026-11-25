<?php

declare(strict_types=1);

/*
 * Platform administration, for super-admins only: users and roles, business onboarding and
 * review, and payments across every business. Access is checked by the controllers and policies.
 */

use App\Http\Controllers\Admin\BusinessApprovalController;
use App\Http\Controllers\Admin\BusinessChangeRequestController;
use App\Http\Controllers\Admin\BusinessInvitationController as AdminBusinessInvitationController;
use App\Http\Controllers\Admin\BusinessOnboardingController;
use App\Http\Controllers\Admin\BusinessOwnerController;
use App\Http\Controllers\Admin\BusinessRejectionController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PaymentEventController;
use App\Http\Controllers\Admin\PaymentRefundController as AdminPaymentRefundController;
use App\Http\Controllers\Admin\PayoutRequestController as AdminPayoutRequestController;
use App\Http\Controllers\Admin\ResendBusinessInvitationController;
use App\Http\Controllers\Admin\SubscriptionPaymentController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'phone.verified'])->group(function (): void {
    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::resource('businesses', BusinessOnboardingController::class)->except(['destroy']);
        Route::resource('payments', AdminPaymentController::class)->only(['index', 'show']);
        Route::post('payments/{payment}/refund', [AdminPaymentRefundController::class, 'store'])->name('payments.refund.store');
        Route::get('payment-events', [PaymentEventController::class, 'index'])->name('payment-events.index');
        Route::resource('payout-requests', AdminPayoutRequestController::class)->only(['index', 'update']);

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
    });
});
