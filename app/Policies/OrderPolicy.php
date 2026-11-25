<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Permissions are checked in the business the user is currently working in.
 * Payment, fulfillment and cancellation changes all count as updating the order.
 */
final class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('orders:view');
    }

    /**
     * Viewing orders across businesses is reserved for platform super-admins.
     */
    public function viewPlatform(User $user): bool
    {
        return false;
    }

    public function view(User $user, Order $order): Response
    {
        return $this->withinCurrentBusiness($order, $user->can('orders:view'));
    }

    public function create(User $user): bool
    {
        return $user->can('orders:create');
    }

    public function update(User $user, Order $order): Response
    {
        return $this->withinCurrentBusiness($order, $user->can('orders:update'));
    }

    /**
     * Another business's order answers 404 so its existence is not revealed.
     */
    private function withinCurrentBusiness(Order $order, bool $allowed): Response
    {
        if ($order->business_id !== getPermissionsTeamId()) {
            return Response::denyAsNotFound();
        }

        return $allowed ? Response::allow() : Response::deny();
    }
}
