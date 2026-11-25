<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Actions\ChangeUserStatus;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

trait ChangesUserStatus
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
            new Middleware('permission:users:status'),
        ];
    }

    /**
     * Authorize, validate the reason, record the change and redirect back.
     */
    private function changeStatus(Request $request, User $user, UserStatus $status, bool $requiresReason, string $message): RedirectResponse
    {
        $actor = $request->user();

        abort_unless($actor instanceof User, 401);
        abort_unless($actor->can('users:status'), 403);
        abort_if($actor->is($user) || $user->isSuperAdmin(), 403);
        abort_unless(
            $user->status !== UserStatus::Banned
                || $status !== UserStatus::Active
                || $actor->isSuperAdmin(),
            403,
        );

        $this->authorize('changeStatus', [$user, $status]);

        $validated = $request->validate([
            'reason' => [$requiresReason ? 'required' : 'nullable', 'string', 'max:1000'],
        ]);

        app(ChangeUserStatus::class)->handle($user, $status, $actor, $validated['reason'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('users.index');
    }
}
