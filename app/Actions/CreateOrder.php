<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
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
    use CalculatesMoney;

    public function __construct(
        private FindOrCreateCustomer $findOrCreateCustomer,
        private ResolveOrderLines $resolveLines,
        private RecordInventoryTransaction $recordTransaction,
        private MarkOrderPaid $markPaid,
        private ApplyCoupon $applyCoupon,
        private AssignOrderTrackingCode $assignTrackingCode,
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
     * @param  Customer|array{name: string, phone: string, email?: string|null, address?: string|null, city?: string|null, region?: string|null, country?: string|null, latitude?: float|null, longitude?: float|null, mapbox_id?: string|null, landmark?: string|null}  $customer
     * @param  list<array{product_variation_id: string, quantity: int}>  $items
     * @param  array{delivery_address?: string|null, delivery_city?: string|null, delivery_region?: string|null, delivery_country?: string|null, delivery_latitude?: float|null, delivery_longitude?: float|null, delivery_mapbox_id?: string|null, delivery_landmark?: string|null, notes?: string|null, discount?: string|null, tax?: string|null}  $details
     *
     * A coupon comes off after the manual discount (see RepriceOrder).
     *
     * @throws ValidationException when an item is unavailable, the discount is larger than the order, or the coupon cannot be used.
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
        ?string $couponCode = null,
    ): Order {
        return DB::transaction(function () use ($business, $customer, $items, $details, $paymentMethod, $alreadyPaid, $createdBy, $source, $couponCode): Order {
            $customer = $customer instanceof Customer ? $customer : $this->findOrCreateCustomer->handle($business, $customer);
            $lines = $this->resolveLines->handle($business, $items);

            $subtotal = array_sum(array_map(fn (array $line): int => $line['unit_minor'] * $line['quantity'], $lines));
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
                ...self::deliveryLocation($details, $customer),
                'delivery_landmark' => $details['delivery_landmark'] ?? $customer->landmark,
                'notes' => $details['notes'] ?? null,
                'source' => $source,
                'expires_at' => now()->addHours(Order::UNTOUCHED_HOLD_HOURS),
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['variation']->product_id,
                    'product_variation_id' => $line['variation']->id,
                    'product_name' => $line['variation']->product->name,
                    'variation_name' => $line['variation']->product->has_variations ? $line['variation']->name : null,
                    'quantity' => $line['quantity'],
                    'unit_price' => self::fromMinor($line['unit_minor']),
                    'total' => self::fromMinor($line['unit_minor'] * $line['quantity']),
                ]);

                $this->reserve($order, $line['variation'], $line['quantity'], $line['index'], $createdBy);
            }

            $this->assignTrackingCode->handle($order);

            if ($couponCode !== null && mb_trim($couponCode) !== '') {
                $this->applyCoupon->handle($order, $couponCode);
            }

            if ($alreadyPaid) {
                $this->markPaid->handle($order, $createdBy);
            }

            return $order->refresh();
        });
    }

    /**
     * The order's own delivery address wins; otherwise the customer's saved one is used whole,
     * never field by field.
     *
     * @param  array<string, mixed>  $details
     * @return array{delivery_address: string|null, delivery_city: string|null, delivery_region: string|null, delivery_country: string|null, delivery_latitude: float|null, delivery_longitude: float|null, delivery_mapbox_id: string|null}
     */
    private static function deliveryLocation(array $details, Customer $customer): array
    {
        $fields = ['address', 'city', 'region', 'country', 'latitude', 'longitude', 'mapbox_id'];
        $useDetails = filled($details['delivery_address'] ?? null);

        return collect($fields)->mapWithKeys(fn (string $field): array => [
            "delivery_{$field}" => $useDetails ? ($details["delivery_{$field}"] ?? null) : $customer->{$field},
        ])->all();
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
