<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\LocationValidationRules;
use App\Concerns\NormalizesPhoneInput;
use App\Enums\BusinessType;
use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * Shared by the business settings page (the current business) and the admin edit page.
 */
final class UpdateBusinessRequest extends FormRequest
{
    use LocationValidationRules;
    use NormalizesPhoneInput;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->business());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $business = $this->business();

        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(BusinessType::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('businesses', 'email')->ignore($business)],
            'phone' => ['nullable', 'string', 'regex:'.self::PHONE_PATTERN, Rule::unique('businesses', 'phone')->ignore($business)],
            ...self::locationRules(required: true),
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3'],
            'logo' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('2mb')],
            'remove_logo' => ['boolean'],
            'cover' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('4mb')],
            'remove_cover' => ['boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function businessAttributes(): array
    {
        return $this->safe()->except(['logo', 'remove_logo', 'cover', 'remove_cover']);
    }

    public function business(): Business
    {
        $business = $this->route('business');

        return $business instanceof Business
            ? $business
            : Business::query()->findOrFail(getPermissionsTeamId());
    }

    /**
     * Stores the shop's phone as +233…, which WhatsApp and SMS links need.
     */
    protected function prepareForValidation(): void
    {
        $this->normalizePhoneInput('phone');
    }
}
