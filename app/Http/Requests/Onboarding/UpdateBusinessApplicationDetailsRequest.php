<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Concerns\LocationValidationRules;
use App\Concerns\NormalizesPhoneInput;
use App\Enums\BusinessType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The business's contact details and location, step two of self-onboarding.
 */
final class UpdateBusinessApplicationDetailsRequest extends FormRequest
{
    use LocationValidationRules;
    use NormalizesPhoneInput;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $businessId = getPermissionsTeamId();

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(BusinessType::class)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('businesses', 'email')->ignore($businessId)],
            'phone' => ['required', 'string', 'regex:'.self::PHONE_PATTERN, Rule::unique('businesses', 'phone')->ignore($businessId)],
            ...self::locationRules(required: true),
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3'],
        ];
    }

    /**
     * Stores the shop's phone as +233…, which WhatsApp and SMS links need.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizePhoneInput('phone');
    }
}
