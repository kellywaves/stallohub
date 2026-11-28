<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\BroadcastAudience;
use App\Concerns\BroadcastValidationRules;
use App\Enums\BusinessStatus;
use App\Models\Broadcast;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * StalloHub's broadcast to businesses; free, so there is no credit check.
 */
final class StorePlatformBroadcastRequest extends FormRequest
{
    use BroadcastValidationRules;

    /**
     * Only super-admins send platform broadcasts; they pass through Gate::before.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewPlatform', Broadcast::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => $this->bodyRules(),
            'audience' => ['required', 'array'],
            'audience.type' => ['required', Rule::in([BroadcastAudience::BUSINESSES])],
            'audience.statuses' => ['nullable', 'array'],
            'audience.statuses.*' => [Rule::enum(BusinessStatus::class)],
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
                if ($validator->errors()->isEmpty()) {
                    $this->validateFilledLength($validator, null);
                }
            },
        ];
    }

    /**
     * @return array{type: string, statuses: list<string>}
     */
    public function audience(): array
    {
        /** @var list<string> $statuses */
        $statuses = array_values((array) $this->validated('audience.statuses', []));

        return ['type' => BroadcastAudience::BUSINESSES, 'statuses' => $statuses];
    }

    public function sendAt(): ?CarbonImmutable
    {
        return $this->filled('send_at') ? CarbonImmutable::parse((string) $this->validated('send_at')) : null;
    }
}
