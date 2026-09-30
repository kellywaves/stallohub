<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends merchants who have not set up a business yet, or who are still filling in their
 * application, to the onboarding wizard instead of an empty dashboard.
 */
final class EnsureBusinessOnboarded
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->isSuperAdmin()) {
            return $next($request);
        }

        $businessId = getPermissionsTeamId();

        if ($businessId === null) {
            $hasInvitations = BusinessInvitation::query()->pending()->forEmail($user->email)->exists();

            return $hasInvitations ? $next($request) : to_route('onboarding.show');
        }

        // A draft has not been submitted yet: finishing it comes first. Once submitted, the merchant
        // works in the dashboard and the review banner points back to the application when needed.
        if (Business::query()->whereKey($businessId)->first(['id', 'status'])?->status === BusinessStatus::Draft) {
            return to_route('onboarding.show');
        }

        return $next($request);
    }
}
