<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\BusinessInvitationController as AdminBusinessInvitationController;
use App\Http\Controllers\Admin\BusinessOnboardingController;
use App\Http\Controllers\Admin\BusinessOwnerController;
use App\Http\Controllers\Admin\ResendBusinessInvitationController;
use App\Http\Controllers\BusinessInvitationController;
use App\Http\Controllers\BusinessUserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\InvitationAcceptanceController;
use App\Http\Controllers\InvitationRegistrationController;
use App\Http\Controllers\PendingInvitationAcceptanceController;
use App\Http\Controllers\ResendTeamInvitationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::resource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{category:id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category:id}', [CategoryController::class, 'destroy'])->name('categories.destroy');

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
        Route::resource('businesses', BusinessOnboardingController::class)->only(['index', 'create', 'store', 'show']);

        Route::scopeBindings()->group(function (): void {
            Route::post('businesses/{business}/invitations/{invitation}/resend', ResendBusinessInvitationController::class)
                ->name('businesses.invitations.resend');
            Route::delete('businesses/{business}/invitations/{invitation}', [AdminBusinessInvitationController::class, 'destroy'])
                ->name('businesses.invitations.revoke');
        });

        Route::put('businesses/{business}/owner', [BusinessOwnerController::class, 'update'])
            ->name('businesses.owner.update');
    });
});

Route::middleware('throttle:20,1')->prefix('invitations/{token}')->name('invitations.')->group(function (): void {
    Route::get('/', [BusinessInvitationController::class, 'show'])->name('show');
    Route::post('accept', [InvitationAcceptanceController::class, 'store'])->middleware('auth')->name('accept');
    Route::post('register', [InvitationRegistrationController::class, 'store'])->middleware('guest')->name('register');
});

require __DIR__.'/settings.php';
