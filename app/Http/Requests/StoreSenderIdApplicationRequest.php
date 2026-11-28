<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\SenderIdStatus;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Models\SenderIdApplication;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class StoreSenderIdApplicationRequest extends FormRequest
{
    use ResolvesCurrentBusiness;

    public function authorize(): bool
    {
        return $this->user()->can('business:update');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $business = $this->currentBusiness();

        return [
            'sender_id' => [
                'required',
                'string',
                'min:3',
                'max:11',
                'regex:/^(?=.*[A-Za-z])[A-Za-z0-9 ]+$/',
                function (string $attribute, mixed $value, Closure $fail) use ($business): void {
                    if ($business->senderIdApplications()->where('status', SenderIdStatus::Pending)->exists()) {
                        $fail(__('You already have a sender ID waiting for review.'));
                    } elseif (SenderIdApplication::isTakenByAnotherBusiness((string) $value, $business->id)) {
                        $fail(__('This sender ID is already taken.'));
                    }
                },
            ],
            'purpose' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sender_id.regex' => __('Use only letters, numbers and spaces, with at least one letter.'),
        ];
    }
}
