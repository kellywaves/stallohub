<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\OrderPayout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class RefundOrderPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', OrderPayout::class);
    }

    /**
     * The reference is required for Moolre refunds, which are sent by hand; RefundDisputedOrder checks that.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
