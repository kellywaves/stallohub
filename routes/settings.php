<?php

declare(strict_types=1);

use App\Http\Controllers\Settings\BusinessController;
use App\Http\Controllers\Settings\PayoutController;
use App\Http\Controllers\Settings\PhoneChangeController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SenderIdController;
use App\Http\Middleware\RequirePasswordIfSet;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function (): void {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'phone.verified'])->group(function (): void {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('settings/phone', [PhoneChangeController::class, 'store'])->name('phone-change.send');
    Route::put('settings/phone', [PhoneChangeController::class, 'update'])->name('phone-change.update');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePasswordIfSet::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/business', [BusinessController::class, 'edit'])->name('business.edit');
    Route::put('settings/business', [BusinessController::class, 'update'])->name('business.update');

    Route::get('settings/payouts', [PayoutController::class, 'edit'])->name('payouts.edit');
    Route::put('settings/payouts', [PayoutController::class, 'update'])->name('payouts.update');

    Route::get('settings/sender-id', [SenderIdController::class, 'edit'])->name('sender-id.edit');
    Route::post('settings/sender-id', [SenderIdController::class, 'store'])->name('sender-id.store');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', fn () => response()->json([
    'enroll' => route('security.edit'),
    'manage' => route('security.edit'),
]))->name('well-known.passkeys');
