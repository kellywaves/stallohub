<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\BroadcastAudience;
use App\Actions\EstimateBroadcast;
use App\Concerns\BroadcastValidationRules;
use App\Http\Controllers\Concerns\ResolvesCurrentBusiness;
use App\Models\Broadcast;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A business's broadcast to its own customers. Refused up front when the estimate is more than
 * the business's SMS credits.
 */
final class StoreBroadcastRequest extends FormRequest
{
    use BroadcastValidationRules;
    use ResolvesCurrentBusiness;

    public function authorize(): bool
    {
        return $this->user()->can('create', Broadcast::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => $this->bodyRules(),
            'audience' => ['required', 'array'],
            'audience.type' => ['required', Rule::in([BroadcastAudience::CUSTOMERS])],
            'audience.ordered_within_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'send_at' => $this->sendAtRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->broadcastMessages();
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $business = $this->currentBusiness();
                $this->validateFilledLength($validator, $business);

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $estimate = resolve(EstimateBroadcast::class)->handle((string) $this->input('body'), $this->audience(), $business);

                if ($estimate['credits'] > $business->sms_credits) {
                    $validator->errors()->add('body', __('This needs about :needed credits and you have :balance. Buy more credits first.', [
                        'needed' => $estimate['credits'],
                        'balance' => $business->sms_credits,
                    ]));
                }
            },
        ];
    }

    /**
     * @return array{type: string, ordered_within_days: int|null}
     */
    public function audience(): array
    {
        $days = $this->input('audience.ordered_within_days');

        return [
            'type' => BroadcastAudience::CUSTOMERS,
            'ordered_within_days' => filled($days) ? (int) $days : null,
        ];
    }

    public function sendAt(): ?CarbonImmutable
    {
        return $this->filled('send_at') ? CarbonImmutable::parse((string) $this->validated('send_at')) : null;
    }
}
