<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\LocationValidationRules;
use App\Enums\BusinessType;
use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

final class OnboardBusinessRequest extends FormRequest
{
    use LocationValidationRules;

    /**
     * @return array<string, array<int, string>>
     */
    public static function ownerRules(): array
    {
        return [
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'string', 'email', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:20'],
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
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('businesses', 'phone')],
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
     * @return array<string, mixed>
     */
    public function businessDetails(): array
    {
        return $this->safe()->except(['owner_name', 'owner_email', 'owner_phone', 'logo', 'cover']);
    }

    /**
     * @return array{name: string, email: string, phone: string|null}
     */
    public function owner(): array
    {
        return [
            'name' => $this->string('owner_name')->toString(),
            'email' => $this->string('owner_email')->toString(),
            'phone' => $this->input('owner_phone'),
        ];
    }
}
