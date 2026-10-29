<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\NormalizePhoneNumber;
use App\Enums\MobileMoneyNetwork;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The phone and network a mobile money payment request goes to. Mobile money requests only work
 * for Ghana numbers, so the phone is normalised as one (+233…) before validation.
 */
final class StorePaymentRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('order'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\+233[2-5]\d{8}$/'],
            'network' => ['required', Rule::enum(MobileMoneyNetwork::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a valid Ghana mobile money number.'),
        ];
    }

    public function network(): MobileMoneyNetwork
    {
        return MobileMoneyNetwork::from($this->string('network')->toString());
    }

    protected function prepareForValidation(): void
    {
        if (filled($this->input('phone'))) {
            $this->merge(['phone' => app(NormalizePhoneNumber::class)->handle((string) $this->input('phone'), 'GH')]);
        }
    }
}
