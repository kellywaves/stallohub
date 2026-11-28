<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SmsCreditReason;
use App\Exceptions\NotEnoughSmsCredits;
use App\Models\Business;
use App\Models\SmsCreditTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Takes a broadcast's cost from the business's SMS credits, under a lock, or refuses with
 * NotEnoughSmsCredits and changes nothing. The balance never goes below zero.
 */
final readonly class SpendSmsCredits
{
    /**
     * @throws NotEnoughSmsCredits
     */
    public function handle(Business $business, int $credits, string $broadcastId): SmsCreditTransaction
    {
        return DB::transaction(function () use ($business, $credits, $broadcastId): SmsCreditTransaction {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);

            if ($locked->sms_credits < $credits) {
                throw NotEnoughSmsCredits::forBalance($credits, $locked->sms_credits);
            }

            $balance = $locked->sms_credits - $credits;

            $locked->forceFill(['sms_credits' => $balance])->save();
            $business->sms_credits = $balance;
            $business->syncOriginalAttribute('sms_credits');

            return $locked->smsCreditTransactions()->create([
                'credits' => -$credits,
                'balance_after' => $balance,
                'reason' => SmsCreditReason::BroadcastSpend,
                'broadcast_id' => $broadcastId,
            ]);
        });
    }
}
