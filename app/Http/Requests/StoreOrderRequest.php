<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Order::class);
    }

    /**
     * Either pick an existing customer or enter a new one (found again later by phone).
     * Availability, prices and ownership of the items are checked by CreateOrder.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $money = ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'];

        return [
            'customer_id' => ['nullable', 'string', Rule::exists('customers', 'id')
                ->where('business_id', getPermissionsTeamId())
                ->withoutTrashed()],
            'customer' => ['required_without:customer_id', 'nullable', 'array'],
            'customer.name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'customer.phone' => ['required_without:customer_id', 'nullable', 'string', 'max:30'],
            'customer.email' => ['nullable', 'string', 'email', 'max:255'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_variation_id' => ['required', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],

            'delivery_address' => ['nullable', 'string', 'max:255'],
            'delivery_city' => ['nullable', 'string', 'max:255'],
            'delivery_region' => ['nullable', 'string', 'max:255'],
            'delivery_landmark' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'discount' => $money,
            'tax' => $money,

            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'already_paid' => ['boolean'],
        ];
    }

    /**
     * @return array{name: string, phone: string, email: string|null, address: string|null, city: string|null, region: string|null, landmark: string|null}
     */
    public function newCustomer(): array
    {
        return [
            'name' => $this->string('customer.name')->trim()->toString(),
            'phone' => $this->string('customer.phone')->toString(),
            'email' => $this->input('customer.email'),
            'address' => $this->input('delivery_address'),
            'city' => $this->input('delivery_city'),
            'region' => $this->input('delivery_region'),
            'landmark' => $this->input('delivery_landmark'),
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
     * @return array<string, string|null>
     */
    public function orderDetails(): array
    {
        return $this->safe()->only([
            'delivery_address', 'delivery_city', 'delivery_region', 'delivery_landmark', 'notes',
            'discount', 'tax',
        ]);
    }
}
