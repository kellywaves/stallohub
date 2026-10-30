<?php

declare(strict_types=1);

/*
 * The self-onboarding wizard where a merchant sets up their business for super-admin review.
 * Super admins are kept out: they review businesses and never own one.
 */

use App\Http\Controllers\Onboarding\ApplicationDetailsController;
use App\Http\Controllers\Onboarding\ApplicationPaymentController;
use App\Http\Controllers\Onboarding\ApplicationProductController;
use App\Http\Controllers\Onboarding\ApplicationStoreController;
use App\Http\Controllers\Onboarding\ApplicationSubmissionController;
use App\Http\Controllers\Onboarding\BusinessApplicationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'phone.verified', 'not.super-admin'])->prefix('onboarding')->name('onboarding.')->group(function (): void {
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
