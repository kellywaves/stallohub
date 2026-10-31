<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\PauseOverdueStores;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:pause-overdue')]
#[Description('Warn live stores whose monthly fee is overdue, and pause those past the grace period')]
final class PauseOverdueStoresCommand extends Command
{
    public function handle(PauseOverdueStores $pauseOverdueStores): int
    {
        ['warned' => $warned, 'paused' => $paused] = $pauseOverdueStores->handle();

        $this->components->info("Warned {$warned} and paused {$paused} ".str('store')->plural($warned + $paused).'.');

        return self::SUCCESS;
    }
}
