<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserStatus;
use App\Models\User;

final class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('users:view');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user): bool
    {
        return $user->can('users:view');
    }

    /**
     * Determine whether the user can browse dating app members.
     */
    public function viewAnyMembers(User $user): bool
    {
        return $user->can('members:view');
    }

    /**
     * Determine whether the user can view a member's full details.
     * Only accounts with the user role are reachable through this page.
     */
    public function viewMember(User $user, User $model): bool
    {
        return $user->can('members:view') && $model->isMember();
    }

    /**
     * Determine whether the user can work through the moderation queue.
     */
    public function moderateAnyMembers(User $user): bool
    {
        return $user->can('members:moderate');
    }

    /**
     * Determine whether the user can override AI moderation of a member's photos and bio.
     */
    public function moderateMember(User $user, User $model): bool
    {
        return $user->can('members:moderate') && $model->isMember();
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('users:create');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user): bool
    {
        return $user->can('users:update');
    }

    /**
     * Determine whether the user can impersonate the model.
     */
    public function impersonate(User $user, User $model): bool
    {
        if ($user->is($model)) {
            return false;
        }

        return $user->canImpersonate() && $model->canBeImpersonated();
    }

    /**
     * Determine whether the user can move the model to the given status.
     */
    public function changeStatus(User $actor, User $target, UserStatus $to): bool
    {
        if (! $actor->can('users:status') || $actor->is($target) || $target->isSuperAdmin()) {
            return false;
        }

        if ($target->status === UserStatus::Banned && $to === UserStatus::Active) {
            return $actor->isSuperAdmin();
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, User $model): bool
    {
        if ($user->is($model)) {
            return false;
        }

        return $user->can('users:delete');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(): bool
    {
        return false;
    }
}
