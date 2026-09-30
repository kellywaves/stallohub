<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\LocationValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A customer's checkout from the business's mini store; anyone with the store link may order.
 * Availability, prices and ownership of the items are checked by CreateOrder.
 */
final class StoreStorefrontOrderRequest extends FormRequest
{
    use LocationValidationRules;

    public const string PAY_ONLINE = 'online';

    public const string PAY_ON_DELIVERY = 'on_delivery';

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],

            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_variation_id' => ['required', 'string', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],

            ...self::locationRules('delivery_', required: true),
            'delivery_landmark' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],

            'coupon_code' => ['nullable', 'string', 'max:50'],
            'payment_option' => ['required', Rule::in([self::PAY_ONLINE, self::PAY_ON_DELIVERY])],
        ];
    }

    public function paysOnline(): bool
    {
        return $this->validated('payment_option') === self::PAY_ONLINE;
    }

    /**
     * The delivery address is also kept on a new customer, so their next order starts with it.
     *
     * @return array{name: string, phone: string, email: string|null, address: string|null, city: string|null, region: string|null, country: string|null, latitude: float|null, longitude: float|null, mapbox_id: string|null, landmark: string|null}
     */
    public function customer(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'phone' => $this->string('phone')->toString(),
            'email' => $this->validated('email'),
            'address' => $this->validated('delivery_address'),
            'city' => $this->validated('delivery_city'),
            'region' => $this->validated('delivery_region'),
            'country' => $this->validated('delivery_country'),
            'latitude' => $this->filled('delivery_latitude') ? (float) $this->validated('delivery_latitude') : null,
            'longitude' => $this->filled('delivery_longitude') ? (float) $this->validated('delivery_longitude') : null,
            'mapbox_id' => $this->validated('delivery_mapbox_id'),
            'landmark' => $this->validated('delivery_landmark'),
        ];
    }

    /**
     * @return list<array{product_variation_id: string, quantity: int}>
     */
    public function orderItems(): array
    {
        return collect((array) $this->validated('items'))
            ->map(fn (array $item): array => [
                'product_variation_id' => (string) $item['product_variation_id'],
                'quantity' => (int) $item['quantity'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function orderDetails(): array
    {
        return $this->safe()->only([
            'delivery_address', 'delivery_city', 'delivery_region', 'delivery_country',
            'delivery_latitude', 'delivery_longitude', 'delivery_mapbox_id', 'delivery_landmark', 'notes',
        ]);
    }
}
