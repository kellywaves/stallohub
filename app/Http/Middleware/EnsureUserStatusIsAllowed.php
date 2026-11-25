<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Mirror\Facades\Mirror;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserStatusIsAllowed
{
    /**
     * Sign out accounts whose status no longer permits access.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->status->canLogIn() || Mirror::active()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('status', __('Your account is :status.', [
            'status' => mb_strtolower($user->status->label()),
        ]));
    }
}
