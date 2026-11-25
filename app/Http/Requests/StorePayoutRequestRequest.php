<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class StorePayoutRequestRequest extends FormRequest
{
    /**
     * Only those who manage where the money goes can ask for it.
     */
    public function authorize(): bool
    {
        return $this->user()->can('business:payouts');
    }

    /**
     * The balance and minimum are checked by RequestPayout, inside its lock.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.regex' => __('Enter an amount such as 150 or 150.50.'),
        ];
    }
}
