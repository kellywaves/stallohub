<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\OrderPayout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class ResolveUncertainRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', OrderPayout::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'outcome' => ['required', 'in:refunded,not_refunded'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
