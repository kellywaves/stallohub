<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Notifications\StorePausedForOverdueFee;
use App\Notifications\SubscriptionFeeOverdue;

/**
 * Run once a day. Live stores whose fee is overdue get one warning text a few days before the
 * grace period ends, then are paused the day after it ends.
 */
final readonly class PauseOverdueStores
{
    public const int WARNING_DAYS = 3;

    public function __construct(private TextBusiness $textBusiness)
    {
        //
    }

    /**
     * @return array{warned: int, paused: int}
     */
    public function handle(): array
    {
        $graceDays = (int) config('app.subscription.grace_days');
        $today = now()->startOfDay()->toImmutable();

        $warned = 0;

        Business::query()
            ->where('status', BusinessStatus::Active)
            ->whereDate('subscription_paid_until', $today->subDays($graceDays - self::WARNING_DAYS))
            ->each(function (Business $business) use (&$warned): void {
                $this->textBusiness->handle($business, new SubscriptionFeeOverdue($business));
                $warned++;
            });

        $paused = 0;

        Business::query()
            ->where('status', BusinessStatus::Active)
            ->whereDate('subscription_paid_until', '<', $today->subDays($graceDays))
            ->each(function (Business $business) use (&$paused): void {
                $business->update(['status' => BusinessStatus::Paused]);
                $this->textBusiness->handle($business, new StorePausedForOverdueFee($business));
                $paused++;
            });

        return ['warned' => $warned, 'paused' => $paused];
    }
}
