<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Business;
use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'customer_id' => ['bail', 'nullable', 'string', 'uuid', Rule::exists('customers', 'id')
                ->where('business_id', getPermissionsTeamId())
                ->withoutTrashed()],
            'customer' => ['required_without:customer_id', 'nullable', 'array'],
            'customer.name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
            'customer.phone' => ['required_without:customer_id', 'nullable', 'string', 'max:30'],
            'customer.email' => ['nullable', 'string', 'email', 'max:255'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_variation_id' => ['required', 'string', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],

            'notes' => ['nullable', 'string', 'max:2000'],

            'discount' => $money,
            'tax' => $money,
            'coupon_code' => ['nullable', 'string', 'max:50'],

            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'already_paid' => ['boolean'],
        ];
    }

    /**
     * "Online" means the customer pays through Moolre from their order link, so online payments
     * must be switched on and the order cannot already be paid.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('payment_method') !== PaymentMethod::Online->value) {
                    return;
                }

                if ($this->boolean('already_paid')) {
                    $validator->errors()->add('payment_method', __('Choose how the customer paid.'));
                } elseif (Business::query()->find(getPermissionsTeamId())?->acceptsOnlinePayments() !== true) {
                    $validator->errors()->add('payment_method', __('Online payment is not available right now.'));
                }
            },
        ];
    }

    /**
     * @return array{name: string, phone: string, email: string|null}
     */
    public function newCustomer(): array
    {
        return [
            'name' => $this->string('customer.name')->trim()->toString(),
            'phone' => $this->string('customer.phone')->toString(),
            'email' => $this->input('customer.email'),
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
     * @return array<string, string|float|null>
     */
    public function orderDetails(): array
    {
        return $this->safe()->only(['notes', 'discount', 'tax']);
    }
}
