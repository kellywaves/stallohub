<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\SwitchCurrentBusiness;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Scopes Spatie role and permission checks to the business the user is working in.
 */
final class SetCurrentBusiness
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            setPermissionsTeamId($this->resolveBusinessId($request, $user));
        }

        return $next($request);
    }

    /**
     * Use the business stored in the session while the user is still a member of it,
     * otherwise fall back to the first business they joined.
     */
    private function resolveBusinessId(Request $request, User $user): ?string
    {
        $session = $request->session();
        $storedBusinessId = $session->get(SwitchCurrentBusiness::SESSION_KEY);

        if (is_string($storedBusinessId) && $user->businesses()->whereKey($storedBusinessId)->exists()) {
            return $storedBusinessId;
        }

        /** @var string|null $businessId */
        $businessId = $user->businesses()
            ->orderByPivot('created_at')
            ->value('businesses.id');

        if ($businessId === null) {
            $session->forget(SwitchCurrentBusiness::SESSION_KEY);

            return null;
        }

        $session->put(SwitchCurrentBusiness::SESSION_KEY, $businessId);

        return $businessId;
    }
}
