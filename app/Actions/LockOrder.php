<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Order;

/**
 * Re-reads the order under a row lock inside the caller's transaction, so two requests (or a request
 * and the expiry job) cannot both act on the same state and move its stock twice.
 */
final readonly class LockOrder
{
    public function handle(Order $order): Order
    {
        $locked = Order::query()->with('items.variation')->lockForUpdate()->findOrFail($order->id);

        $order->setRawAttributes($locked->getAttributes(), sync: true);
        $order->setRelation('items', $locked->items);

        return $order;
    }
}
