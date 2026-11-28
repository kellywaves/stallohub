<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\SenderIdApplication;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class ReviewSenderIdApplicationRequest extends FormRequest
{
    /**
     * Only super-admins review sender IDs; they pass through Gate::before.
     */
    public function authorize(): bool
    {
        return $this->user()->can('review', SenderIdApplication::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'in:approve,reject'],
            'note' => ['nullable', 'required_if:decision,reject', 'string', 'max:300'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required_if' => __('Tell the business why.'),
        ];
    }

    public function approves(): bool
    {
        return $this->validated('decision') === 'approve';
    }

    public function note(): ?string
    {
        return $this->filled('note') ? $this->string('note')->trim()->toString() : null;
    }
}
