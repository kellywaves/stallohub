<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A merchant starts setting up their own business. It is saved as a draft owned by them and only
 * goes live once a super-admin approves it.
 */
final readonly class StartBusinessApplication
{
    public function __construct(
        private WithinBusinessScope $withinBusiness,
        private SwitchCurrentBusiness $switchBusiness,
    ) {
        //
    }

    /**
     * The application the user has started and that has not been approved or rejected yet.
     */
    public static function openApplicationFor(User $user): ?Business
    {
        return Business::query()
            ->where('created_by', $user->id)
            ->whereIn('status', [BusinessStatus::Draft, BusinessStatus::UnderReview, BusinessStatus::ChangesRequested])
            ->latest()
            ->first();
    }

    /**
     * @param  array{name: string, type: string}  $details
     *
     * @throws AuthorizationException when the user is a super admin: they review businesses, never own one.
     * @throws ValidationException when the user already has an application that is not finished.
     */
    public function handle(User $user, array $details): Business
    {
        if ($user->isSuperAdmin()) {
            throw new AuthorizationException(__('Super admins review businesses and cannot create one.'));
        }

        if (self::openApplicationFor($user) instanceof Business) {
            throw ValidationException::withMessages([
                'name' => __('You already have a business application in progress.'),
            ]);
        }

        return DB::transaction(function () use ($user, $details): Business {
            $business = Business::query()->create([
                'name' => $details['name'],
                'type' => $details['type'],
                'status' => BusinessStatus::Draft,
                'created_by' => $user->id,
            ]);

            $business->members()->syncWithoutDetaching([$user->id]);
            $this->withinBusiness->handle($business->id, fn () => $user->unsetRelation('roles')->assignRole(Role::BUSINESS_OWNER));
            $user->unsetRelation('roles');

            $this->switchBusiness->handle($user, $business);

            return $business;
        });
    }
}
