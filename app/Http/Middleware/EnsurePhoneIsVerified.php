<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps accounts whose phone number has not been confirmed by SMS code out of the app.
 */
final class EnsurePhoneIsVerified
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->phone_verified_at === null) {
            return $request->expectsJson()
                ? abort(403, 'Your phone number is not verified.')
                : to_route('phone-verification.show');
        }

        return $next($request);
    }
}
