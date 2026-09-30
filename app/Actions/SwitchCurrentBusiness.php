<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Session\Session;

final readonly class SwitchCurrentBusiness
{
    public const string SESSION_KEY = 'current_business_id';

    public function __construct(private Session $session)
    {
        //
    }

    /**
     * @throws AuthorizationException when the user is not a member of the business.
     */
    public function handle(User $user, Business $business): void
    {
        throw_unless(
            $user->businesses()->whereKey($business->getKey())->exists(),
            AuthorizationException::class,
            'You are not a member of this business.',
        );

        $this->session->put(self::SESSION_KEY, $business->getKey());

        setPermissionsTeamId($business->getKey());
        $user->unsetRelation('roles')->unsetRelation('permissions');
    }
}
