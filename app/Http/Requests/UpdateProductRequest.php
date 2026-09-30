<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\ProductValidationRules;
use App\Models\Product;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

final class UpdateProductRequest extends FormRequest
{
    use ProductValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('update', $this->product());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->productRules(),
            'remove_images' => ['array'],
            'remove_images.*' => ['string'],
            'cover_image' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateVariations($validator, $this->product()),
            function (Validator $validator): void {
                $remaining = $this->product()->getMedia(Product::IMAGES_COLLECTION)
                    ->whereNotIn('uuid', (array) $this->input('remove_images', []))
                    ->count();

                if ($remaining + count((array) $this->file('images', [])) > Product::MAX_IMAGES) {
                    $validator->errors()->add('images', __('A product can have at most :max images.', ['max' => Product::MAX_IMAGES]));
                }
            },
        ];
    }

    public function product(): Product
    {
        /** @var Product $product */
        $product = $this->route('product');

        return $product;
    }
}
