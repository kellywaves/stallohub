<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BroadcastStatus;
use App\Models\Broadcast;

/**
 * Calls off a broadcast that has not started. Nothing was charged yet, so nothing is refunded.
 * Returns false when it already started.
 */
final readonly class CancelBroadcast
{
    public function handle(Broadcast $broadcast): bool
    {
        $cancelled = Broadcast::query()
            ->whereKey($broadcast->id)
            ->where('status', BroadcastStatus::Scheduled)
            ->update(['status' => BroadcastStatus::Cancelled, 'finished_at' => now()]);

        $broadcast->refresh();

        return $cancelled === 1;
    }
}
