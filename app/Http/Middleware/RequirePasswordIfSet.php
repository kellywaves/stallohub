<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Asks for password confirmation like Laravel's RequirePassword, but lets accounts that have
 * no password through, since there is nothing they could confirm.
 */
final readonly class RequirePasswordIfSet
{
    public function __construct(private RequirePassword $requirePassword)
    {
        //
    }

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $redirectToRoute = null, ?string $passwordTimeoutSeconds = null): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->password === null) {
            return $next($request);
        }

        return $this->requirePassword->handle($request, $next, $redirectToRoute, $passwordTimeoutSeconds);
    }
}
