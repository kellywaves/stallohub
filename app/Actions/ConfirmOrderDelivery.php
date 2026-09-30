<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * The customer confirms where the order should go. The location is also kept on their customer
 * record, so their next order starts with it and they only need to tap "save".
 */
final readonly class ConfirmOrderDelivery
{
    private const array LOCATION = ['address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id', 'landmark'];

    public function __construct(private LockOrder $lockOrder)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $delivery  Keys prefixed with delivery_ (delivery_address, …).
     *
     * @throws InvalidOrderTransition once the order is being prepared or is closed.
     */
    public function handle(Order $order, array $delivery): Order
    {
        return DB::transaction(function () use ($order, $delivery): Order {
            $this->lockOrder->handle($order);

            if (! $order->acceptsDeliveryChanges()) {
                throw new InvalidOrderTransition(__('This order is already being prepared. Message the shop to change the delivery details.'));
            }

            $location = collect(self::LOCATION)
                ->mapWithKeys(fn (string $field): array => [$field => $delivery["delivery_{$field}"] ?? null]);

            $order->update($location->mapWithKeys(fn (mixed $value, string $field): array => ["delivery_{$field}" => $value])->all());
            $order->customer?->update($location->all());

            return $order;
        });
    }
}
