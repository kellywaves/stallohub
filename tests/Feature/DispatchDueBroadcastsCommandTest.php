<?php

declare(strict_types=1);

use App\Enums\BroadcastStatus;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use Illuminate\Support\Facades\Bus;

test('due scheduled broadcasts start and future and cancelled ones do not', function (): void {
    Bus::fake();
    $due = Broadcast::factory()->create(['scheduled_at' => now()->subMinute()]);
    Broadcast::factory()->create(['scheduled_at' => now()->addHour()]);
    Broadcast::factory()->create(['scheduled_at' => now()->subMinute(), 'status' => BroadcastStatus::Cancelled]);

    $this->artisan('broadcasts:dispatch-due')->expectsOutputToContain('Started 1 broadcast.')->assertSuccessful();

    Bus::assertDispatchedTimes(SendBroadcast::class, 1);
    Bus::assertDispatched(SendBroadcast::class, fn (SendBroadcast $job): bool => $job->broadcast->is($due));
});
