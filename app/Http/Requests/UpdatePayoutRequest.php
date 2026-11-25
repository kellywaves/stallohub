<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\MobileMoneyNetwork;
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payout_method' => ['required', Rule::enum(PayoutMethod::class)],
            'network' => ['nullable', 'required_if:payout_method,'.PayoutMethod::MobileMoney->value, Rule::enum(MobileMoneyNetwork::class)],
            'bank_name' => ['nullable', 'required_if:payout_method,'.PayoutMethod::Bank->value, 'string', 'max:100'],
            'account_number' => ['required', 'string', 'regex:/^\d{9,20}$/'],
            'account_name' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'account_number.regex' => __('Enter the account or MoMo number using digits only.'),
            'network.required_if' => __('Choose the mobile money network.'),
            'bank_name.required_if' => __('Enter the name of the bank.'),
        ];
    }

    public function payoutMethod(): PayoutMethod
    {
        return PayoutMethod::from($this->string('payout_method')->toString());
    }

    /**
     * The network's name for MoMo, or the bank's name, as it is shown on payouts.
     */
    public function providerName(): string
    {
        return $this->payoutMethod() === PayoutMethod::MobileMoney
            ? MobileMoneyNetwork::from($this->string('network')->toString())->label()
            : $this->string('bank_name')->trim()->toString();
    }

    protected function prepareForValidation(): void
    {
        $number = preg_replace('/\D+/', '', (string) $this->input('account_number'));

        $this->merge(['account_number' => $number]);
    }
}
