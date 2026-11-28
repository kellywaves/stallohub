<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BroadcastStatus;
use App\Enums\DeliveryStatus;
use App\Enums\SmsCreditReason;
use App\Models\Broadcast;
use App\Models\Business;
use Illuminate\Support\Facades\DB;

/**
 * Marks a broadcast as sent once every text has been tried, keeps its sent and failed totals, and
 * gives a business back the credits of texts that failed (once, however often this runs).
 */
final readonly class FinishBroadcast
{
    public function __construct(private AddSmsCredits $addCredits)
    {
        //
    }

    public function handle(Broadcast $broadcast): void
    {
        $count = fn (DeliveryStatus $status): int => $broadcast->recipients()->where('status', $status)->count();

        $broadcast->update([
            'status' => BroadcastStatus::Sent,
            'finished_at' => now(),
            'sent_count' => $count(DeliveryStatus::Sent),
            'failed_count' => $count(DeliveryStatus::Failed),
        ]);

        $business = $broadcast->business;

        if (! $business instanceof Business) {
            return;
        }

        DB::transaction(function () use ($broadcast, $business): void {
            Broadcast::query()->lockForUpdate()->findOrFail($broadcast->id);

            $alreadyRefunded = $business->smsCreditTransactions()
                ->where('broadcast_id', $broadcast->id)
                ->where('reason', SmsCreditReason::BroadcastRefund)
                ->exists();
            $failedSegments = (int) $broadcast->recipients()->where('status', DeliveryStatus::Failed)->sum('segments');

            if (! $alreadyRefunded && $failedSegments > 0) {
                $this->addCredits->handle($business, $failedSegments, SmsCreditReason::BroadcastRefund, details: ['broadcast_id' => $broadcast->id]);
            }
        });
    }
}
