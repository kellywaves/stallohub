<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;

/**
 * Roughly what a broadcast will cost before it is sent: who it would reach now and the segments of
 * one text, rendered with long placeholder values so the estimate is a ceiling. StartBroadcast
 * charges the exact amount.
 *
 * @phpstan-import-type Audience from BroadcastAudience
 */
final readonly class EstimateBroadcast
{
    private const array LONG_VALUES = [
        'first_name' => 'Xxxxxxxxxxxx',
        'name' => 'Xxxxxxxxxxxx Xxxxxxxxxxxx',
        'business_name' => 'Xxxxxxxxxxxxxxxxxxxx',
    ];

    public function __construct(
        private BroadcastAudience $audience,
        private RenderBroadcastMessage $render,
        private CountSmsSegments $countSegments,
    ) {
        //
    }

    /**
     * @param  Audience  $audience
     * @return array{recipients: int, segments_per_message: int, credits: int}
     */
    public function handle(string $body, array $audience, ?Business $business): array
    {
        $message = mb_substr($this->longestMessage($body, $business), 0, StartBroadcast::MAX_LENGTH);

        $recipients = $this->audience->count($audience, $business);
        $segments = mb_trim($body) === '' ? 0 : $this->countSegments->handle($message);

        return [
            'recipients' => $recipients,
            'segments_per_message' => $segments,
            'credits' => $recipients * $segments,
        ];
    }

    /**
     * The text as a recipient with long names would get it, including the business-name prefix
     * a business without its own sender ID gets.
     */
    public function longestMessage(string $body, ?Business $business): string
    {
        $prefix = $business instanceof Business && $business->approvedSenderId() === null ? "{$business->name}: " : '';
        $values = $business instanceof Business ? ['business_name' => $business->name] + self::LONG_VALUES : self::LONG_VALUES;

        return $prefix.$this->render->handle($body, $values);
    }
}
