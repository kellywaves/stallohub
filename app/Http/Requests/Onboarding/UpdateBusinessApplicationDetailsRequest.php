<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Concerns\LocationValidationRules;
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
            'phone' => ['required', 'string', 'max:20', Rule::unique('businesses', 'phone')->ignore($businessId)],
            ...self::locationRules(required: true),
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3'],
        ];
    }
}
