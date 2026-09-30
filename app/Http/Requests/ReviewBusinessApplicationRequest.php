<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A super-admin's note when asking for changes or rejecting an application; the merchant reads it.
 */
final class ReviewBusinessApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Business::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'max:2000'],
        ];
    }
}
