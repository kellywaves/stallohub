<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\Auth\SendPhoneVerificationCodeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('verify-phone', [PhoneVerificationController::class, 'show'])->name('phone-verification.show');
    Route::post('verify-phone/send', SendPhoneVerificationCodeController::class)->name('phone-verification.send');
    Route::post('verify-phone', [PhoneVerificationController::class, 'store'])->name('phone-verification.store');
});
