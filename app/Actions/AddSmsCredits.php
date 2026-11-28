<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SmsCreditReason;
use App\Models\Business;
use App\Models\SmsCreditTransaction;
use App\Models\User;
use App\Notifications\SmsCreditsAdded;
use Illuminate\Support\Facades\DB;

/**
 * Adds SMS credits to a business and records why, under a lock so two changes never lose each
 * other. A top-up texts the business its new balance.
 */
final readonly class AddSmsCredits
{
    public function __construct(private TextBusiness $textBusiness)
    {
        //
    }

    /**
     * @param  array{amount_paid?: string|null, reference?: string|null, note?: string|null, broadcast_id?: string|null}  $details
     */
    public function handle(Business $business, int $credits, SmsCreditReason $reason, ?User $by = null, array $details = []): SmsCreditTransaction
    {
        $transaction = DB::transaction(function () use ($business, $credits, $reason, $by, $details): SmsCreditTransaction {
            $locked = Business::query()->lockForUpdate()->findOrFail($business->id);
            $balance = $locked->sms_credits + $credits;

            $locked->forceFill(['sms_credits' => $balance])->save();
            $business->sms_credits = $balance;
            $business->syncOriginalAttribute('sms_credits');

            return $locked->smsCreditTransactions()->create([
                'credits' => $credits,
                'balance_after' => $balance,
                'reason' => $reason,
                'amount_paid' => $details['amount_paid'] ?? null,
                'reference' => $details['reference'] ?? null,
                'note' => $details['note'] ?? null,
                'broadcast_id' => $details['broadcast_id'] ?? null,
                'created_by' => $by?->id,
            ]);
        });

        if ($reason === SmsCreditReason::TopUp) {
            $this->textBusiness->handle($business, new SmsCreditsAdded($transaction));
        }

        return $transaction;
    }
}
