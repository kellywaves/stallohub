<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creating and editing a coupon share every rule; only the unique code check ignores the coupon
 * being edited.
 */
final class SaveCouponRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $coupon = $this->coupon();

        return $coupon instanceof Coupon
            ? $this->user()->can('update', $coupon)
            : $this->user()->can('create', Coupon::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $money = ['numeric', 'max:9999999999999.99', 'decimal:0,2'];
        $isPercentage = $this->input('type') === CouponType::Percentage->value;

        return [
            'code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/',
                // Deleted coupons keep their code so old orders still show which coupon they used.
                Rule::unique('coupons', 'code')->where('business_id', getPermissionsTeamId())->ignore($this->coupon()),
            ],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', ...$money, 'gt:0', ...($isPercentage ? ['max:100'] : [])],
            'minimum_order_amount' => ['nullable', ...$money, 'min:0'],
            'maximum_discount' => ['nullable', ...$money, 'gt:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'usage_limit_per_customer' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['required', Rule::enum(CouponStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => __('Use only letters, numbers, dashes and underscores.'),
            'code.unique' => __('You already have a coupon with this code.'),
            'value.max' => __('A percentage cannot be more than 100.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function couponAttributes(): array
    {
        $attributes = $this->validated();

        // A cap only means something for percentages.
        if ($attributes['type'] === CouponType::Fixed->value) {
            $attributes['maximum_discount'] = null;
        }

        return $attributes;
    }

    public function coupon(): ?Coupon
    {
        $coupon = $this->route('coupon');

        return $coupon instanceof Coupon ? $coupon : null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => Coupon::normalizeCode($this->input('code'))]);
        }
    }
}
