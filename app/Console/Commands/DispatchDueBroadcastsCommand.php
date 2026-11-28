<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BroadcastStatus;
use App\Jobs\SendBroadcast;
use App\Models\Broadcast;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('broadcasts:dispatch-due')]
#[Description('Start sending scheduled broadcasts whose time has come')]
final class DispatchDueBroadcastsCommand extends Command
{
    public function handle(): int
    {
        $due = 0;

        Broadcast::query()
            ->where('status', BroadcastStatus::Scheduled)
            ->where('scheduled_at', '<=', now())
            ->eachById(function (Broadcast $broadcast) use (&$due): void {
                SendBroadcast::dispatch($broadcast);
                $due++;
            });

        $this->components->info("Started {$due} ".str('broadcast')->plural($due).'.');

        return self::SUCCESS;
    }
}
