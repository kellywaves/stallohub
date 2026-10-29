<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginCodeController;
use App\Http\Controllers\Auth\PasswordResetCodeController;
use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\Auth\SendLoginCodeController;
use App\Http\Controllers\Auth\SendPasswordResetCodeController;
use App\Http\Controllers\Auth\SendPhoneVerificationCodeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('verify-phone', [PhoneVerificationController::class, 'show'])->name('phone-verification.show');
    Route::post('verify-phone/send', SendPhoneVerificationCodeController::class)->name('phone-verification.send');
    Route::post('verify-phone', [PhoneVerificationController::class, 'store'])->name('phone-verification.store');
});

Route::middleware('guest')->group(function (): void {
    Route::post('login/code', SendLoginCodeController::class)->middleware('throttle:10,1')->name('login-code.send');
    Route::get('login/code', [LoginCodeController::class, 'show'])->name('login-code.show');
    Route::post('login/code/verify', [LoginCodeController::class, 'store'])->middleware('throttle:10,1')->name('login-code.store');

    Route::get('forgot-password', ForgotPasswordController::class)->name('password.request');
    Route::post('forgot-password', SendPasswordResetCodeController::class)->middleware('throttle:10,1')->name('password.email');
    Route::get('reset-password', [PasswordResetCodeController::class, 'show'])->name('password.reset');
    Route::post('reset-password', [PasswordResetCodeController::class, 'update'])->middleware('throttle:10,1')->name('password.update');
});
