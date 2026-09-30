<?php

declare(strict_types=1);

namespace App\Concerns;

/**
 * Addresses are picked from Mapbox, so text fields only count when they arrive with the
 * Mapbox ID and coordinates of the result they came from.
 */
trait LocationValidationRules
{
    /**
     * @return array<string, array<int, string>>
     */
    protected static function locationRules(string $prefix = '', bool $required = false): array
    {
        $presence = $required ? 'required' : 'nullable';

        return [
            "{$prefix}address" => [$presence, 'string', 'max:255', "required_with:{$prefix}mapbox_id"],
            "{$prefix}city" => ['nullable', 'string', 'max:255'],
            "{$prefix}region" => ['nullable', 'string', 'max:255'],
            "{$prefix}country" => ['nullable', 'string', 'size:2'],
            "{$prefix}latitude" => [$presence, 'numeric', 'between:-90,90', "required_with:{$prefix}mapbox_id"],
            "{$prefix}longitude" => [$presence, 'numeric', 'between:-180,180', "required_with:{$prefix}mapbox_id"],
            "{$prefix}mapbox_id" => [$presence, 'string', 'max:255', "required_with:{$prefix}address"],
        ];
    }
}
