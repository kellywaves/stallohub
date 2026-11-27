<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderSource;
use App\Enums\PaymentMethod;
use App\Models\Business;
use App\Models\Order;
use App\Notifications\OrderPlacedOnDelivery;
use Illuminate\Validation\ValidationException;

/**
 * A customer checks out from the business's mini store. Online orders are paid through Moolre
 * from the order link; the rest are paid in cash when the rider arrives, and those customers are
 * texted their order link straight away (online payers get theirs once the payment goes through).
 */
final readonly class PlaceStorefrontOrder
{
    public function __construct(
        private CreateOrder $createOrder,
        private TextOrderCustomer $textCustomer,
    ) {
        //
    }

    /**
     * @param  array{name: string, phone: string, email?: string|null, address?: string|null, city?: string|null, region?: string|null, country?: string|null, latitude?: float|null, longitude?: float|null, mapbox_id?: string|null, landmark?: string|null}  $customer
     * @param  list<array{product_variation_id: string, quantity: int}>  $items
     * @param  array{delivery_address?: string|null, delivery_city?: string|null, delivery_region?: string|null, delivery_country?: string|null, delivery_latitude?: float|null, delivery_longitude?: float|null, delivery_mapbox_id?: string|null, delivery_landmark?: string|null, notes?: string|null}  $details
     *
     * @throws ValidationException when an item is unavailable, the coupon cannot be used, or the business cannot take online payments.
     */
    public function handle(Business $business, array $customer, array $items, array $details, bool $payOnline, ?string $couponCode = null): Order
    {
        if ($payOnline && ! $business->acceptsOnlinePayments()) {
            throw ValidationException::withMessages(['payment_option' => __('This shop only takes payment on delivery.')]);
        }

        $order = $this->createOrder->handle(
            $business,
            $customer,
            $items,
            array_intersect_key($details, array_flip([
                'delivery_address', 'delivery_city', 'delivery_region', 'delivery_country',
                'delivery_latitude', 'delivery_longitude', 'delivery_mapbox_id', 'delivery_landmark', 'notes',
            ])),
            $payOnline ? PaymentMethod::Online : PaymentMethod::Cash,
            source: OrderSource::Storefront,
            couponCode: $couponCode,
        );

        // The phone the customer typed themselves: the vendor can edit the customer record later, not this.
        $order->forceFill(['customer_contact_phone' => $order->customer?->phone])->save();

        if (! $payOnline) {
            $this->textCustomer->handle($order, new OrderPlacedOnDelivery($order));
        }

        return $order;
    }
}
