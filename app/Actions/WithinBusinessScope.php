<?php

declare(strict_types=1);

namespace App\Actions;

use Closure;

/**
 * Roles are scoped per business (Spatie teams). Runs the callback with the given business as the active
 * scope, then restores whatever scope was active before.
 */
final readonly class WithinBusinessScope
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function handle(?string $businessId, Closure $callback): mixed
    {
        $previousBusinessId = getPermissionsTeamId();

        setPermissionsTeamId($businessId);

        try {
            return $callback();
        } finally {
            setPermissionsTeamId($previousBusinessId);
        }
    }
}
