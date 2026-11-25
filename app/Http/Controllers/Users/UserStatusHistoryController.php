<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserStatusChangeResource;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

final class UserStatusHistoryController extends Controller implements HasMiddleware
{
    private const int LIMIT = 50;

    /**
     * Get the middleware that should be assigned to the controller.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware('permission:users:view'),
        ];
    }

    /**
     * The user's most recent status changes, newest first.
     */
    public function index(User $user): AnonymousResourceCollection
    {
        $this->authorize('view', $user);

        return UserStatusChangeResource::collection(
            $user->statusChanges()
                ->with('changedBy:id,name')
                ->latest()
                ->latest('id')
                ->limit(self::LIMIT)
                ->get(),
        );
    }
}
