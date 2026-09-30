<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Permissions are checked in the business the user is currently working in.
 */
final class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customers:view');
    }

    public function view(User $user, Customer $customer): Response
    {
        return $this->withinCurrentBusiness($customer, $user->can('customers:view'));
    }

    public function create(User $user): bool
    {
        return $user->can('customers:create');
    }

    public function update(User $user, Customer $customer): Response
    {
        return $this->withinCurrentBusiness($customer, $user->can('customers:update'));
    }

    public function delete(User $user, Customer $customer): Response
    {
        return $this->withinCurrentBusiness($customer, $user->can('customers:delete'));
    }

    /**
     * Another business's customer answers 404 so their existence is not revealed.
     */
    private function withinCurrentBusiness(Customer $customer, bool $allowed): Response
    {
        if ($customer->business_id !== getPermissionsTeamId()) {
            return Response::denyAsNotFound();
        }

        return $allowed ? Response::allow() : Response::deny();
    }
}
