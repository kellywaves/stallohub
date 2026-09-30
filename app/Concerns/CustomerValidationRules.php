<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Actions\NormalizePhoneNumber;
use App\Models\Business;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Shared by the customer requests. The phone is normalised before validation so uniqueness
 * compares one format (+233…) no matter how it was typed.
 */
trait CustomerValidationRules
{
    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.unique' => __('Another customer already uses this phone number.'),
            'phone.regex' => __('Enter a valid phone number.'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function customerRules(Unique $uniquePhone): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+\d{9,15}$/', $uniquePhone],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function uniquePhoneInCurrentBusiness(): Unique
    {
        return Rule::unique('customers', 'phone')->where('business_id', getPermissionsTeamId());
    }

    protected function prepareForValidation(): void
    {
        if (filled($this->input('phone'))) {
            $country = Business::query()->whereKey(getPermissionsTeamId())->value('country');

            $this->merge(['phone' => app(NormalizePhoneNumber::class)->handle((string) $this->input('phone'), $country)]);
        }
    }
}
