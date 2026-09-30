<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Permissions are checked in the business the user is currently working in.
 */
final class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('categories:view');
    }

    public function create(User $user): bool
    {
        return $user->can('categories:create');
    }

    public function update(User $user, Category $category): Response
    {
        return $this->withinCurrentBusiness($category, $user->can('categories:update'));
    }

    public function delete(User $user, Category $category): Response
    {
        return $this->withinCurrentBusiness($category, $user->can('categories:delete'));
    }

    /**
     * Another business's category answers 404 so its existence is not revealed.
     */
    private function withinCurrentBusiness(Category $category, bool $allowed): Response
    {
        if ($category->business_id !== getPermissionsTeamId()) {
            return Response::denyAsNotFound();
        }

        return $allowed ? Response::allow() : Response::deny();
    }
}
