<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PayoutMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdatePayoutRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('business:payouts');
    }

    /**
     * The bank code is checked against Paystack's own list by the controller.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payout_method' => ['required', Rule::enum(PayoutMethod::class)],
            'bank_code' => ['required', 'string', 'max:20'],
            'account_number' => ['required', 'string', 'regex:/^\d{9,20}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'account_number.regex' => __('Enter the account or MoMo number using digits only.'),
        ];
    }

    public function payoutMethod(): PayoutMethod
    {
        return PayoutMethod::from($this->string('payout_method')->toString());
    }

    protected function prepareForValidation(): void
    {
        $number = preg_replace('/\D+/', '', (string) $this->input('account_number'));

        $this->merge(['account_number' => $number]);
    }
}
