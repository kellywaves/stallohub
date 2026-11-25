<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\InventoryTransactionType;
use App\Models\Product;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreProductStockRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('update', $this->product());
    }

    /**
     * Quantities are entered as positive numbers; adjustments pick a direction.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_variation_id' => ['bail', 'required', 'string', 'uuid', Rule::exists('product_variations', 'id')->where('product_id', $this->product()->id)],
            'type' => ['required', Rule::enum(InventoryTransactionType::class)->only(InventoryTransactionType::manual())],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'direction' => ['required_if:type,'.InventoryTransactionType::Adjustment->value, 'nullable', Rule::in(['add', 'remove'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->type() === InventoryTransactionType::Adjustment && ! $this->filled('notes')) {
                    $validator->errors()->add('notes', __('Say why the stock is being adjusted.'));
                }
            },
        ];
    }

    public function type(): InventoryTransactionType
    {
        return InventoryTransactionType::from($this->string('type')->toString());
    }

    public function signedQuantity(): int
    {
        $quantity = $this->integer('quantity');

        $removes = $this->type() === InventoryTransactionType::Adjustment && $this->input('direction') === 'remove';

        return $removes ? -$quantity : $quantity;
    }

    public function product(): Product
    {
        /** @var Product $product */
        $product = $this->route('product');

        return $product;
    }
}
