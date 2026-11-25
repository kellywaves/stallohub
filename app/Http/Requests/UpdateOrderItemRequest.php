<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Replaces the items of an unpaid order. Ownership and availability of each item are checked
 * by UpdateOrderItems.
 */
final class UpdateOrderItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('update', $this->order());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $money = ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'];

        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_variation_id' => ['required', 'string', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'discount' => $money,
            'tax' => $money,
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
     * @return array{discount: string|null, tax: string|null}
     */
    public function amounts(): array
    {
        return [
            'discount' => $this->input('discount') ?? '0',
            'tax' => $this->input('tax') ?? '0',
        ];
    }

    public function order(): Order
    {
        /** @var Order $order */
        $order = $this->route('order');

        return $order;
    }
}
