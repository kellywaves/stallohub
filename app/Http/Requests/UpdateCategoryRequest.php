<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

final class UpdateCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): Response
    {
        return Gate::forUser($this->user())->inspect('update', $this->category());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', StoreCategoryRequest::uniqueNameInCurrentBusiness()->ignore($this->category())],
            ...StoreCategoryRequest::sharedRules(),
            'remove_image' => ['boolean'],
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

    private function category(): Category
    {
        /** @var Category $category */
        $category = $this->route('category');

        return $category;
    }
}
