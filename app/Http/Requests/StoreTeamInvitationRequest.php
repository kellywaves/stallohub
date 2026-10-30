<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Concerns\NormalizesPhoneInput;
use App\Models\Business;
use App\Models\Role;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreTeamInvitationRequest extends FormRequest
{
    use NormalizesPhoneInput;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('members:invite');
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
            'phone' => ['required', 'string', 'regex:'.self::PHONE_PATTERN, $this->notAlreadyAMember(...)],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'role' => ['required', 'string', Rule::in(Role::assignableInBusiness())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Enter a valid phone number.'),
        ];
    }

    /**
     * @return array{name: string, phone: string, email: string|null}
     */
    public function invitee(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'phone' => $this->string('phone')->toString(),
            'email' => $this->filled('email') ? $this->string('email')->toString() : null,
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhoneInput('phone');
    }

    /**
     * @param  Closure(string): void  $fail
     */
    private function notAlreadyAMember(string $attribute, mixed $value, Closure $fail): void
    {
        $isMember = is_string($value) && Business::query()
            ->whereKey(getPermissionsTeamId())
            ->whereHas('members', fn (Builder $query): Builder => $query->where('phone', $value))
            ->exists();

        if ($isMember) {
            $fail(__('This person is already a member of your business.'));
        }
    }
}
