<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\Unique;

final class StoreCategoryRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function sharedRules(): array
    {
        return [
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'image' => ['nullable', File::image()->types(['jpeg', 'png', 'webp'])->max('2mb')],
        ];
    }

    /**
     * Two businesses may both have "Drinks"; one business may not have it twice.
     */
    public static function uniqueNameInCurrentBusiness(): Unique
    {
        return Rule::unique('categories', 'name')
            ->where('business_id', getPermissionsTeamId())
            ->withoutTrashed();
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Category::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', self::uniqueNameInCurrentBusiness()],
            ...self::sharedRules(),
        ];
    }

    /**
     * @return array{name: string, description: string|null, status: bool, sort_order: int}
     */
    public function categoryAttributes(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'description' => $this->input('description'),
            'status' => $this->boolean('status', true),
            'sort_order' => $this->integer('sort_order'),
        ];
    }
}
