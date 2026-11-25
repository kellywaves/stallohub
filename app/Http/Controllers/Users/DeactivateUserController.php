<?php

declare(strict_types=1);

namespace App\Http\Controllers\Users;

use App\Enums\UserStatus;
use App\Http\Controllers\Concerns\ChangesUserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

final class DeactivateUserController extends Controller implements HasMiddleware
{
    use ChangesUserStatus;

    /** Switch off a user's account when it is no longer needed. */
    public function __invoke(Request $request, User $user): RedirectResponse
    {
        return $this->changeStatus($request, $user, UserStatus::Deactivated, requiresReason: false, message: __('User deactivated.'));
    }
}
