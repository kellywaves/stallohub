<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\SubscriptionPaymentMethod;
use App\Models\Business;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreSubscriptionPaymentRequest extends FormRequest
{
    /**
     * Only super-admins record fees; they pass through Gate::before.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Business::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'decimal:0,2', 'min:0.01', 'max:99999999'],
            'months' => ['required', 'integer', 'min:1', 'max:12'],
            'method' => ['required', Rule::enum(SubscriptionPaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100', Rule::requiredIf($this->input('method') !== SubscriptionPaymentMethod::Cash->value)],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.required' => __('Enter the transaction ID from the payment message.'),
            'paid_on.before_or_equal' => __('The payment date cannot be in the future.'),
        ];
    }

    /**
     * @return array{amount: string, months: int, method: SubscriptionPaymentMethod, paid_on: CarbonImmutable, reference: string|null, note: string|null}
     */
    public function details(): array
    {
        return [
            'amount' => (string) $this->validated('amount'),
            'months' => (int) $this->validated('months'),
            'method' => SubscriptionPaymentMethod::from($this->validated('method')),
            'paid_on' => CarbonImmutable::parse($this->validated('paid_on')),
            'reference' => $this->validated('reference'),
            'note' => $this->validated('note'),
        ];
    }
}
