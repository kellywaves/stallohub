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

final class OnboardBusinessRequest extends FormRequest
{
    use LocationValidationRules;
    use NormalizesPhoneInput;

    /**
     * @return array<string, array<int, string>>
     */
    public static function ownerRules(): array
    {
        return [
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_phone' => ['required', 'string', 'regex:'.self::PHONE_PATTERN],
            'owner_email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function ownerMessages(): array
    {
        return [
            'owner_phone.regex' => __('Enter a valid phone number.'),
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Business::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(BusinessType::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('businesses', 'email')],
            'phone' => ['nullable', 'string', 'regex:'.self::PHONE_PATTERN, Rule::unique('businesses', 'phone')],
            ...self::locationRules(required: true),
            'city' => ['required', 'string', 'max:255'],
            'country' => ['required', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3'],
            'logo' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('2mb')],
            'cover' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('4mb')],
            ...self::ownerRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::ownerMessages();
    }

    /**
     * @return array<string, mixed>
     */
    public function businessDetails(): array
    {
        return $this->safe()->except(['owner_name', 'owner_email', 'owner_phone', 'logo', 'cover']);
    }

    /**
     * @return array{name: string, phone: string, email: string|null}
     */
    public function owner(): array
    {
        return [
            'name' => $this->string('owner_name')->toString(),
            'phone' => $this->string('owner_phone')->toString(),
            'email' => $this->filled('owner_email') ? $this->string('owner_email')->toString() : null,
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhoneInput('owner_phone', 'phone');
    }
}
