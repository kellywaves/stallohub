<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Enums\InventoryTransactionType;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Until an order is paid its items can change: quantities, new items, removed items, discount and tax.
 * The stock it holds follows each change, so the reservation always matches what is on the order.
 */
final readonly class UpdateOrderItems
{
    use CalculatesMoney;

    public function __construct(
        private LockOrder $lockOrder,
        private ResolveOrderLines $resolveLines,
        private RecordInventoryTransaction $recordTransaction,
        private RepriceOrder $repriceOrder,
    ) {
        //
    }

    /**
     * Items already on the order keep the price they were ordered at; new items take today's price.
     *
     * @param  list<array{product_variation_id: string, quantity: int}>  $items
     * @param  array{discount?: string|null, tax?: string|null}  $amounts
     *
     * @throws InvalidOrderTransition when the order is paid or closed.
     * @throws ValidationException when an item is unavailable, out of stock, or the discount is too large.
     */
    public function handle(Order $order, array $items, array $amounts = [], ?User $actingUser = null): Order
    {
        return DB::transaction(function () use ($order, $items, $amounts, $actingUser): Order {
            $this->lockOrder->handle($order);

            if ($order->status->isFinal() || $order->isPaid()) {
                throw new InvalidOrderTransition(__('Only unpaid orders can be changed.'));
            }

            // A base collection, so except() below works on these keys rather than on model ids.
            /** @var Collection<string, OrderItem> $existing */
            $existing = $order->items->keyBy('product_variation_id')->toBase();
            $lines = $this->resolveLines->handle($order->business, $items, $existing->keys()->all());
            $keptIds = array_map(fn (array $line): string => $line['variation']->id, $lines);
            $note = __('Order #:number changed', ['number' => $order->order_number]);

            // Give stock back first, so swapping one item for another never fails on stock it is about to free.
            foreach ($existing->except($keptIds) as $removed) {
                $this->move($order, $removed->variation, InventoryTransactionType::Release, $removed->quantity, $note, $actingUser);
                $removed->delete();
            }

            foreach ($lines as $line) {
                $current = $existing->get($line['variation']->id)?->quantity ?? 0;

                if ($line['quantity'] < $current) {
                    $this->move($order, $line['variation'], InventoryTransactionType::Release, $current - $line['quantity'], $note, $actingUser);
                }
            }

            $subtotal = 0;

            foreach ($lines as $line) {
                $item = $existing->get($line['variation']->id);
                $unit = $item instanceof OrderItem ? self::toMinor($item->unit_price) : $line['unit_minor'];
                $added = $line['quantity'] - ($item?->quantity ?? 0);

                if ($added > 0) {
                    $this->reserve($order, $line, $added, $note, $actingUser);
                }

                $attributes = ['quantity' => $line['quantity'], 'total' => self::fromMinor($unit * $line['quantity'])];

                if ($item instanceof OrderItem) {
                    $item->update($attributes);
                } else {
                    $order->items()->create([
                        ...$attributes,
                        'product_id' => $line['variation']->product_id,
                        'product_variation_id' => $line['variation']->id,
                        'product_name' => $line['variation']->product->name,
                        'variation_name' => $line['variation']->product->has_variations ? $line['variation']->name : null,
                        'unit_price' => self::fromMinor($unit),
                    ]);
                }

                $subtotal += $unit * $line['quantity'];
            }

            $discount = self::toMinor($amounts['discount'] ?? $order->discount);
            $tax = self::toMinor($amounts['tax'] ?? $order->tax);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => __('The discount cannot be more than the order amount.')]);
            }

            $order->update([
                'subtotal' => self::fromMinor($subtotal),
                'discount' => self::fromMinor($discount),
                'tax' => self::fromMinor($tax),
            ]);

            return $this->repriceOrder->handle($order)->load('items');
        });
    }

    /**
     * @param  array{index: int, variation: ProductVariation, quantity: int, unit_minor: int}  $line
     */
    private function reserve(Order $order, array $line, int $quantity, string $note, ?User $actingUser): void
    {
        try {
            $this->move($order, $line['variation'], InventoryTransactionType::Reservation, $quantity, $note, $actingUser);
        } catch (InsufficientStockException $exception) {
            throw ValidationException::withMessages(["items.{$line['index']}.quantity" => $exception->getMessage()]);
        }
    }

    private function move(Order $order, ProductVariation $variation, InventoryTransactionType $type, int $quantity, string $note, ?User $actingUser): void
    {
        $this->recordTransaction->handle(
            $variation,
            $type,
            $type->direction() * $quantity,
            $note,
            $actingUser,
            $order,
        );
    }
}
