<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * How the store looks to customers: its link, description and branding.
 */
final class UpdateBusinessApplicationStoreRequest extends FormRequest
{
    /**
     * Words that read like pages of the platform rather than a shop.
     */
    public const array RESERVED_SLUGS = [
        'admin', 'api', 'app', 'dashboard', 'help', 'login', 'logout', 'onboarding', 'register',
        'settings', 'shop', 'shops', 'stallohub', 'store', 'stores', 'support', 'www',
    ];

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'slug' => [
                'required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED_SLUGS),
                Rule::unique('businesses', 'slug')->ignore(getPermissionsTeamId()),
            ],
            'description' => ['required', 'string', 'max:1000'],
            'logo' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('2mb')],
            'cover' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('4mb')],
            'remove_logo' => ['boolean'],
            'remove_cover' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => __('Use lowercase letters, numbers and single dashes, e.g. kofi-threads.'),
            'slug.not_in' => __('That link is reserved. Try another one.'),
            'slug.unique' => __('That link is already taken. Try another one.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => str($this->string('slug')->toString())->lower()->trim()->toString()]);
    }
}
