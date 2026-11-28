<?php

declare(strict_types=1);

namespace App\Actions;

/**
 * Fills a broadcast's placeholders, such as {first_name}, with one recipient's details. A
 * placeholder the recipient has no value for is left empty.
 */
final readonly class RenderBroadcastMessage
{
    /**
     * The placeholders a broadcast can use, with what each one is filled with.
     *
     * @var array<string, string>
     */
    public const array PLACEHOLDERS = [
        'first_name' => 'First name',
        'name' => 'Full name',
        'business_name' => 'Business name',
    ];

    /**
     * @param  array<string, string|null>  $values
     */
    public function handle(string $body, array $values): string
    {
        $replacements = [];

        foreach (array_keys(self::PLACEHOLDERS) as $key) {
            $replacements['{'.$key.'}'] = $values[$key] ?? '';
        }

        return mb_trim(strtr($body, $replacements));
    }
}
