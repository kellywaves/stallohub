<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\SendBusinessStatusReminders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('businesses:send-status-reminders')]
#[Description('Send weekly reminders for draft and paused businesses')]
final class SendBusinessStatusRemindersCommand extends Command
{
    public function handle(SendBusinessStatusReminders $sendReminders): int
    {
        $sent = $sendReminders->handle();

        $this->info("Queued reminders for {$sent} businesses.");

        return self::SUCCESS;
    }
}
