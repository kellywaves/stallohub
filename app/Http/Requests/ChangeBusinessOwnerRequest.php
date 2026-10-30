<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\NormalizesPhoneInput;
use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class ChangeBusinessOwnerRequest extends FormRequest
{
    use NormalizesPhoneInput;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** @var Business $business */
        $business = $this->route('business');

        return $this->user()->can('update', $business);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return OnboardBusinessRequest::ownerRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return OnboardBusinessRequest::ownerMessages();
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
        $this->normalizePhoneInput('owner_phone');
    }
}
