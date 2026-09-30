<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\BusinessUser;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateBusinessUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        /** @var BusinessUser $membership */
        $membership = $this->route('membership');

        return $this->user()->can('update', $membership);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(Role::assignableInBusiness())],
        ];
    }
}
