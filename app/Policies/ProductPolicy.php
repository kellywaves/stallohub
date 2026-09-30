<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Permissions are checked in the business the user is currently working in.
 */
final class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products:view');
    }

    public function create(User $user): bool
    {
        return $user->can('products:create');
    }

    public function update(User $user, Product $product): Response
    {
        return $this->withinCurrentBusiness($product, $user->can('products:update'));
    }

    public function delete(User $user, Product $product): Response
    {
        return $this->withinCurrentBusiness($product, $user->can('products:delete'));
    }

    /**
     * Another business's product answers 404 so its existence is not revealed.
     */
    private function withinCurrentBusiness(Product $product, bool $allowed): Response
    {
        if ($product->business_id !== getPermissionsTeamId()) {
            return Response::denyAsNotFound();
        }

        return $allowed ? Response::allow() : Response::deny();
    }
}
