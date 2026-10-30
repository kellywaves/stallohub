<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Super admins review businesses; they never own one. Keeps them out of the self-onboarding wizard.
 */
final class EnsureUserIsNotSuperAdmin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->isSuperAdmin()) {
            if ($request->expectsJson()) {
                abort(403, 'Super admins cannot create a business.');
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => __('Super admins review businesses and cannot create one.')]);

            return to_route('dashboard');
        }

        return $next($request);
    }
}
