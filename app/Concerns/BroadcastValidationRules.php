<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Actions\EstimateBroadcast;
use App\Actions\RenderBroadcastMessage;
use App\Actions\StartBroadcast;
use App\Models\Business;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

/**
 * The rules every broadcast's text follows, for businesses and StalloHub alike.
 */
trait BroadcastValidationRules
{
    /**
     * @return array<int, ValidationRule|Closure|string>
     */
    protected function bodyRules(): array
    {
        return [
            'required',
            'string',
            'max:'.StartBroadcast::MAX_LENGTH,
            function (string $attribute, mixed $value, Closure $fail): void {
                preg_match_all('/\{(\w+)\}/', (string) $value, $matches);

                foreach ($matches[1] as $placeholder) {
                    if (! array_key_exists($placeholder, RenderBroadcastMessage::PLACEHOLDERS)) {
                        $fail(__('Unknown placeholder {:name}.', ['name' => $placeholder]));

                        return;
                    }
                }
            },
        ];
    }

    /**
     * Refuses a text that could pass the limit once the shop name and long names are filled in,
     * instead of cutting it off mid-sentence when it is sent.
     */
    protected function validateFilledLength(Validator $validator, ?Business $business): void
    {
        $length = mb_strlen(resolve(EstimateBroadcast::class)->longestMessage((string) $this->input('body'), $business));

        if ($length > StartBroadcast::MAX_LENGTH) {
            $validator->errors()->add('body', __('With your shop name and long names filled in, this could reach :length characters. Keep it to :max.', [
                'length' => $length,
                'max' => StartBroadcast::MAX_LENGTH,
            ]));
        }
    }

    /**
     * @return array<int, string>
     */
    protected function sendAtRules(): array
    {
        return ['nullable', 'date', 'after:now'];
    }

    /**
     * @return array<string, string>
     */
    protected function broadcastMessages(): array
    {
        return [
            'send_at.after' => __('Choose a time in the future.'),
        ];
    }
}
