<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('orders:expire')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('broadcasts:dispatch-due')->everyMinute()->withoutOverlapping();
Schedule::command('payments:settle-requests')->everyMinute()->withoutOverlapping();
Schedule::command('payouts:release-due')->hourly()->withoutOverlapping();
Schedule::command('subscriptions:pause-overdue')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('businesses:send-status-reminders')->dailyAt('09:00')->withoutOverlapping();
