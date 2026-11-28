<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Actions\RenderBroadcastMessage;
use App\Actions\StartBroadcast;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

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
