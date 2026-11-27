<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\ReleaseOrderPayout;
use App\Enums\OrderPayoutStatus;
use App\Models\OrderPayout;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('payouts:release-due')]
#[Description('Pay vendors whose customers did not report a problem within the waiting period after delivery')]
final class ReleaseDuePayoutsCommand extends Command
{
    public function handle(ReleaseOrderPayout $release): int
    {
        $released = 0;

        OrderPayout::query()
            ->where('status', OrderPayoutStatus::Held)
            ->whereNull('disputed_at')
            ->whereNotNull('release_due_at')
            ->where('release_due_at', '<=', now())
            ->lazyById()
            ->each(function (OrderPayout $payout) use ($release, &$released): void {
                // One payout that breaks is reported and retried next run; it does not stop the rest.
                try {
                    $release->handle($payout);
                    $released++;
                } catch (Throwable $exception) {
                    report($exception);
                }
            });

        $this->components->info("Released {$released} ".str('payout')->plural($released).'.');

        return self::SUCCESS;
    }
}
