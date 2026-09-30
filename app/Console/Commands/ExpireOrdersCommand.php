<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\ExpireOrder;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:expire')]
#[Description('Expire orders that were not paid within the hold period, releasing their stock')]
final class ExpireOrdersCommand extends Command
{
    public function handle(ExpireOrder $expireOrder): int
    {
        $expired = 0;

        Order::query()->dueToExpire()->each(function (Order $order) use ($expireOrder, &$expired): void {
            if ($expireOrder->handle($order)) {
                $expired++;
            }
        });

        $this->components->info("Expired {$expired} ".str('order')->plural($expired).'.');

        return self::SUCCESS;
    }
}
