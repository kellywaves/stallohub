<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\CustomerValidationRules;
use App\Models\Customer;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class UpdateCustomerRequest extends FormRequest
{
    use CustomerValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('update', $this->customer());
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->customerRules($this->uniquePhoneInCurrentBusiness()->ignore($this->customer())),
            'receives_promotions' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * The customer's details to save. The promotions switch, when sent, becomes the opt-out time,
     * keeping the original time when nothing changed.
     *
     * @return array<string, mixed>
     */
    public function customerAttributes(): array
    {
        $attributes = collect($this->validated())->except('receives_promotions')->all();

        if ($this->has('receives_promotions')) {
            $attributes['sms_opted_out_at'] = $this->boolean('receives_promotions')
                ? null
                : ($this->customer()->sms_opted_out_at ?? now());
        }

        return $attributes;
    }

    private function customer(): Customer
    {
        /** @var Customer $customer */
        $customer = $this->route('customer');

        return $customer;
    }
}
