<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class AdvanceFulfillment
{
    public function __construct(
        private LockOrder $lockOrder,
        private CompleteOrderIfFulfilled $completeIfFulfilled,
        private StartPayoutWaitingPeriod $startWaitingPeriod,
    ) {
        //
    }

    /**
     * Fulfillment waits for payment or the merchant's confirmation and then moves one step at a time. The order completes
     * when it is delivered.
     *
     * @throws InvalidOrderTransition
     */
    public function handle(Order $order, FulfillmentStatus $step, ?User $actingUser = null): Order
    {
        return DB::transaction(function () use ($order, $step, $actingUser): Order {
            $this->lockOrder->handle($order);

            $next = $order->nextFulfillmentStep();

            if ($next === null) {
                throw new InvalidOrderTransition(match (true) {
                    $order->status->isFinal() => __('This order is already :status.', ['status' => mb_strtolower($order->status->label())]),
                    $order->status === OrderStatus::Pending => __('Confirm this order or mark it as paid before preparing it.'),
                    default => __('This order has already been delivered.'),
                });
            }

            if ($step !== $next) {
                throw new InvalidOrderTransition(__('This order must be marked :next first.', ['next' => mb_strtolower($next->label())]));
            }

            $order->update(['fulfillment_status' => $step]);

            if ($step === FulfillmentStatus::Delivered) {
                $this->startWaitingPeriod->handle($order);
            }

            $this->completeIfFulfilled->handle($order, $actingUser);

            return $order;
        });
    }
}
