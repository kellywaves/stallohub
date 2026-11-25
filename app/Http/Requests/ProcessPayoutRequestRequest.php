<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PayoutRequestStatus;
use App\Models\PayoutRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ProcessPayoutRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('process', PayoutRequest::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([PayoutRequestStatus::Paid->value, PayoutRequestStatus::Rejected->value])],
            'reference' => ['nullable', 'string', 'max:100', 'required_if:status,'.PayoutRequestStatus::Paid->value],
            'note' => ['nullable', 'string', 'max:500', 'required_if:status,'.PayoutRequestStatus::Rejected->value],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.required_if' => __('Enter the transfer reference so the business can match the payout.'),
            'note.required_if' => __('Tell the business why the payout was not approved.'),
        ];
    }

    public function outcome(): PayoutRequestStatus
    {
        return PayoutRequestStatus::from($this->string('status')->toString());
    }
}
