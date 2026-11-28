<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BroadcastStatus;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use App\Models\Business;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Saves a broadcast someone wrote: a business's to its customers, or StalloHub's to businesses
 * when $business is null. One without a send time starts straight away in the background; one
 * with a time waits for the scheduler (broadcasts:dispatch-due) and can be cancelled until then.
 *
 * @phpstan-import-type Audience from BroadcastAudience
 */
final readonly class CreateBroadcast
{
    /**
     * @param  Audience  $audience
     */
    public function handle(User $by, ?Business $business, string $body, array $audience, ?CarbonImmutable $sendAt = null): Broadcast
    {
        $broadcast = Broadcast::query()->create([
            'business_id' => $business?->id,
            'body' => mb_trim($body),
            'audience' => $audience,
            'status' => BroadcastStatus::Scheduled,
            'scheduled_at' => $sendAt ?? now(),
            'created_by' => $by->id,
        ]);

        if ($sendAt === null || $sendAt->isPast()) {
            SendBroadcast::dispatch($broadcast);
        }

        return $broadcast;
    }
}
