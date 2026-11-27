<?php

declare(strict_types=1);

use App\Exceptions\InvalidApplicationTransition;
use App\Exceptions\InvalidOrderTransition;
use App\Http\Middleware\EnsurePhoneIsVerified;
use App\Http\Middleware\EnsureUserIsNotSuperAdmin;
use App\Http\Middleware\EnsureUserStatusIsAllowed;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetCurrentBusiness;
use App\Http\Middleware\ShareSeoData;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Moolre and Paystack sign their webhooks instead of sending a CSRF token.
        $middleware->validateCsrfTokens(except: ['webhooks/moolre', 'webhooks/paystack']);

        $middleware->web(append: [
            HandleAppearance::class,
            EnsureUserStatusIsAllowed::class,
            SetCurrentBusiness::class,
            ShareSeoData::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'phone.verified' => EnsurePhoneIsVerified::class,
            'not.super-admin' => EnsureUserIsNotSuperAdmin::class,
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        // An order or application action that is not allowed right now (e.g. cancelling a paid order)
        // is a user mistake, not a server error: send them back with the reason as a toast.
        $exceptions->render(function (InvalidOrderTransition|InvalidApplicationTransition $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 409);
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        });
    })->create();
