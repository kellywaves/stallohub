<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\StartBroadcast;
use App\Models\Broadcast;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Starts sending a broadcast in the background (see StartBroadcast).
 */
final class SendBroadcast implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Broadcast $broadcast)
    {
        //
    }

    public function uniqueId(): string
    {
        return $this->broadcast->id;
    }

    public function handle(StartBroadcast $start): void
    {
        $start->handle($this->broadcast);
    }
}
