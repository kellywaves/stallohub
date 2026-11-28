<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\SmsCreditTransaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class StoreSmsCreditTopUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', SmsCreditTransaction::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'credits' => ['required', 'integer', 'min:1', 'max:1000000'],
            'amount_paid' => ['required', 'decimal:0,2', 'min:0', 'max:99999999'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array{amount_paid: string, reference: string|null, note: string|null}
     */
    public function details(): array
    {
        return [
            'amount_paid' => (string) $this->validated('amount_paid'),
            'reference' => $this->validated('reference'),
            'note' => $this->validated('note'),
        ];
    }
}
