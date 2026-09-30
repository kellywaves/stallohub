<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Coupon;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Permissions are checked in the business the user is currently working in. Applying a coupon to
 * an order is part of updating the order (OrderPolicy), not of managing coupons.
 */
final class CouponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('coupons:view');
    }

    public function view(User $user, Coupon $coupon): Response
    {
        return $this->withinCurrentBusiness($coupon, $user->can('coupons:view'));
    }

    public function create(User $user): bool
    {
        return $user->can('coupons:create');
    }

    public function update(User $user, Coupon $coupon): Response
    {
        return $this->withinCurrentBusiness($coupon, $user->can('coupons:update'));
    }

    public function delete(User $user, Coupon $coupon): Response
    {
        return $this->withinCurrentBusiness($coupon, $user->can('coupons:delete'));
    }

    /**
     * Another business's coupon answers 404 so its existence is not revealed.
     */
    private function withinCurrentBusiness(Coupon $coupon, bool $allowed): Response
    {
        if ($coupon->business_id !== getPermissionsTeamId()) {
            return Response::denyAsNotFound();
        }

        return $allowed ? Response::allow() : Response::deny();
    }
}
