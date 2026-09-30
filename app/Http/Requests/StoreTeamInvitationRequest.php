<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Business;
use App\Models\Role;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreTeamInvitationRequest extends FormRequest
{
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
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $this->notAlreadyAMember(...)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'string', Rule::in(Role::assignableInBusiness())],
        ];
    }

    /**
     * @return array{email: string, name: string|null, phone: string|null}
     */
    public function invitee(): array
    {
        return [
            'email' => $this->string('email')->toString(),
            'name' => $this->input('name'),
            'phone' => $this->input('phone'),
        ];
    }

    /**
     * @param  Closure(string): void  $fail
     */
    private function notAlreadyAMember(string $attribute, mixed $value, Closure $fail): void
    {
        $isMember = is_string($value) && Business::query()
            ->whereKey(getPermissionsTeamId())
            ->whereHas('members', fn (Builder $query): Builder => $query->whereRaw('lower(email) = ?', [mb_strtolower($value)]))
            ->exists();

        if ($isMember) {
            $fail(__('This person is already a member of your business.'));
        }
    }
}
