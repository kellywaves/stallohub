<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class ChangeBusinessOwnerRequest extends FormRequest
{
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
