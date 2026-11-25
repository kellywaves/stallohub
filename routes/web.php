<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PendingInvitationAcceptanceController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureBusinessOnboarded;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::inertia('help', 'legal/help')->name('help');
Route::inertia('privacy', 'legal/privacy')->name('privacy');
Route::inertia('terms', 'legal/terms')->name('terms');
Route::inertia('refunds', 'legal/refunds')->name('refunds');

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', RobotsController::class)->name('robots');

Route::middleware(['auth', 'phone.verified'])->group(function (): void {
    Route::get('dashboard', DashboardController::class)->middleware(EnsureBusinessOnboarded::class)->name('dashboard');

    Route::post('invitations/pending/{invitation}/accept', [PendingInvitationAcceptanceController::class, 'store'])
        ->name('invitations.pending.accept');
});

require __DIR__.'/auth.php';
require __DIR__.'/business.php';
require __DIR__.'/admin.php';
require __DIR__.'/onboarding.php';
require __DIR__.'/storefront.php';
require __DIR__.'/settings.php';
