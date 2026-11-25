<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Actions\NormalizePhoneNumber;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

final class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;
    use ProfileValidationRules;

    public function __construct(private NormalizePhoneNumber $normalizePhone)
    {
        //
    }

    /**
     * Validate and create a newly registered user. The phone number is stored in international
     * form so it can be matched later; it is verified by an SMS code after registration.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $phone = filled($input['phone'] ?? null) ? $this->normalizePhone->handle($input['phone']) : null;

        Validator::make([...$input, 'phone' => $phone], [
            ...$this->profileRules(),
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'phone' => ['required', 'string', 'max:20', Rule::unique(User::class, 'phone')],
            'password' => $this->passwordRules(),
        ], [
            'phone.unique' => __('This phone number is already registered.'),
        ])->validate();

        return User::query()->create([
            'name' => $input['name'],
            'email' => filled($input['email'] ?? null) ? $input['email'] : null,
            'phone' => $phone,
            'password' => $input['password'],
            'status' => UserStatus::Active,
        ]);
    }
}
