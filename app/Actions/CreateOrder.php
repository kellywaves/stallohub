<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\FulfillmentStatus;
use App\Enums\InventoryTransactionType;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InsufficientStockException;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class CreateOrder
{
    public function __construct(
        private FindOrCreateCustomer $findOrCreateCustomer,
        private RecordInventoryTransaction $recordTransaction,
        private MarkOrderPaid $markPaid,
    ) {
        //
    }

    /**
     * The order charges for the goods only: the business arranges a rider, and the customer pays
     * the rider for delivery directly.
     *
     * Every order starts pending and is confirmed once paid. One that is neither paid nor being
     * worked on expires after the hold period. Every item's stock is reserved against the order.
     *
     * @param  Customer|array{name: string, phone: string, email?: string|null, address?: string|null, city?: string|null, region?: string|null, landmark?: string|null}  $customer
     * @param  list<array{product_variation_id: string, quantity: int}>  $items
     * @param  array{delivery_address?: string|null, delivery_city?: string|null, delivery_region?: string|null, delivery_landmark?: string|null, notes?: string|null, discount?: string|null, tax?: string|null}  $details
     *
     * @throws ValidationException when an item is unavailable or the discount is larger than the order.
     */
    public function handle(
        Business $business,
        Customer|array $customer,
        array $items,
        array $details,
        PaymentMethod $paymentMethod,
        bool $alreadyPaid = false,
        ?User $createdBy = null,
        OrderSource $source = OrderSource::Business,
    ): Order {
        return DB::transaction(function () use ($business, $customer, $items, $details, $paymentMethod, $alreadyPaid, $createdBy, $source): Order {
            $customer = $customer instanceof Customer ? $customer : $this->findOrCreateCustomer->handle($business, $customer);
            $lines = $this->buildLines($business, $items);

            $subtotal = array_sum(array_column($lines, 'total_minor'));
            $discount = self::toMinor($details['discount'] ?? null);
            $tax = self::toMinor($details['tax'] ?? null);

            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount' => __('The discount cannot be more than the order amount.')]);
            }

            $order = $business->orders()->create([
                'customer_id' => $customer->id,
                'created_by' => $createdBy?->id,
                'order_number' => $this->nextOrderNumber($business),
                'public_token' => Str::random(40),
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'fulfillment_status' => FulfillmentStatus::Unfulfilled,
                'subtotal' => self::fromMinor($subtotal),
                'discount' => self::fromMinor($discount),
                'tax' => self::fromMinor($tax),
                'total' => self::fromMinor($subtotal + $tax - $discount),
                'payment_method' => $paymentMethod,
                'delivery_address' => $details['delivery_address'] ?? $customer->address,
                'delivery_city' => $details['delivery_city'] ?? $customer->city,
                'delivery_region' => $details['delivery_region'] ?? $customer->region,
                'delivery_landmark' => $details['delivery_landmark'] ?? $customer->landmark,
                'notes' => $details['notes'] ?? null,
                'source' => $source,
                'expires_at' => now()->addHours(Order::UNTOUCHED_HOLD_HOURS),
            ]);

            foreach ($lines as $index => $line) {
                $order->items()->create([
                    'product_id' => $line['variation']->product_id,
                    'product_variation_id' => $line['variation']->id,
                    'product_name' => $line['variation']->product->name,
                    'variation_name' => $line['variation']->product->has_variations ? $line['variation']->name : null,
                    'quantity' => $line['quantity'],
                    'unit_price' => self::fromMinor($line['unit_minor']),
                    'total' => self::fromMinor($line['total_minor']),
                ]);

                $this->reserve($order, $line['variation'], $line['quantity'], $index, $createdBy);
            }

            if ($alreadyPaid) {
                $this->markPaid->handle($order, $createdBy);
            }

            return $order->refresh();
        });
    }

    /**
     * Money is added up in whole pesewas to avoid floating-point rounding.
     */
    private static function toMinor(?string $amount): int
    {
        if ($amount === null || $amount === '') {
            return 0;
        }

        [$whole, $fraction] = array_pad(explode('.', mb_ltrim($amount, '+')), 2, '0');

        return ((int) $whole * 100) + (int) mb_str_pad(mb_substr($fraction, 0, 2), 2, '0');
    }

    private static function fromMinor(int $minor): string
    {
        return sprintf('%d.%02d', intdiv($minor, 100), $minor % 100);
    }

    /**
     * Same variation listed twice becomes one line; prices are snapshotted from the product now.
     *
     * @param  list<array{product_variation_id: string, quantity: int}>  $items
     * @return list<array{variation: ProductVariation, quantity: int, unit_minor: int, total_minor: int}>
     */
    private function buildLines(Business $business, array $items): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $quantities[$item['product_variation_id']] = ($quantities[$item['product_variation_id']] ?? 0) + (int) $item['quantity'];
        }

        $variations = ProductVariation::query()
            ->with('product')
            ->whereKey(array_keys($quantities))
            ->whereHas('product', fn ($query) => $query->where('business_id', $business->id))
            ->get()
            ->keyBy('id');

        $lines = [];

        foreach (array_keys($quantities) as $index => $variationId) {
            $variation = $variations->get($variationId);

            if ($variation === null || ! $variation->status || ! $variation->product->status || $variation->product->trashed()) {
                throw ValidationException::withMessages(["items.{$index}.product_variation_id" => __('This product is not available.')]);
            }

            $unit = self::toMinor($variation->effectivePrice());

            $lines[] = [
                'variation' => $variation,
                'quantity' => $quantities[$variationId],
                'unit_minor' => $unit,
                'total_minor' => $unit * $quantities[$variationId],
            ];
        }

        return $lines;
    }

    private function reserve(Order $order, ProductVariation $variation, int $quantity, int $index, ?User $createdBy): void
    {
        try {
            $this->recordTransaction->handle(
                $variation,
                InventoryTransactionType::Reservation,
                -$quantity,
                __('Order #:number', ['number' => $order->order_number]),
                $createdBy,
                $order,
            );
        } catch (InsufficientStockException $exception) {
            throw ValidationException::withMessages(["items.{$index}.quantity" => $exception->getMessage()]);
        }
    }

    /**
     * Locks the business row so two orders created at once cannot take the same number.
     */
    private function nextOrderNumber(Business $business): int
    {
        Business::query()->whereKey($business->id)->lockForUpdate()->first();

        $highest = (int) Order::query()->withTrashed()->where('business_id', $business->id)->max('order_number');

        return max(Order::FIRST_ORDER_NUMBER - 1, $highest) + 1;
    }
}
