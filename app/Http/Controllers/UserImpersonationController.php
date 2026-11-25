<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Mirror\Exceptions\CannotLeaveImpersonation;
use Mirror\Exceptions\CannotStartImpersonation;
use Mirror\Facades\Mirror;

final class UserImpersonationController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('permission:users:impersonate', only: ['store']),
        ];
    }

    /**
     * Start impersonating the specified user.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        $this->authorize('impersonate', $user);

        try {
            Mirror::impersonate(
                target: $user,
                guard: 'web',
                context: [
                    'return_to' => $this->resolveReturnUrl(),
                    'ip_address' => $request->ip(),
                ],
            );
        } catch (CannotStartImpersonation $exception) {
            report($exception);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Unable to impersonate this user.'),
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Now impersonating :name.', ['name' => $user->name]),
        ]);

        return to_route('dashboard');
    }

    /**
     * Stop the active impersonation session and return to the original user.
     */
    public function destroy(): RedirectResponse
    {
        try {
            $context = Mirror::leave();
        } catch (CannotLeaveImpersonation $exception) {
            report($exception);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('No active impersonation session found.'),
            ]);

            return to_route('dashboard');
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Exited impersonation session.'),
        ]);

        $returnTo = is_string($context['return_to'] ?? null) ? $context['return_to'] : null;

        if ($returnTo !== null && str_starts_with($returnTo, '/') && ! str_starts_with($returnTo, '//')) {
            return redirect()->to($returnTo);
        }

        return to_route('users.index');
    }

    private function resolveReturnUrl(): string
    {
        $previous = url()->previous();
        $appUrl = mb_rtrim((string) config('app.url'), '/');

        if ($appUrl !== '' && str_starts_with($previous, $appUrl)) {
            $path = mb_substr($previous, mb_strlen($appUrl));

            return $path !== '' ? $path : route('users.index', absolute: false);
        }

        $parsedPath = parse_url($previous, PHP_URL_PATH);
        $parsedQuery = parse_url($previous, PHP_URL_QUERY);

        if (is_string($parsedPath) && str_starts_with($parsedPath, '/')) {
            return $parsedQuery ? "{$parsedPath}?{$parsedQuery}" : $parsedPath;
        }

        return route('users.index', absolute: false);
    }
}
