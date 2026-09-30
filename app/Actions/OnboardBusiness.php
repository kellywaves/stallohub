<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a business on a merchant's behalf. It stays pending until the invited owner accepts.
 */
final readonly class OnboardBusiness
{
    public function __construct(private InviteBusinessMember $inviteMember)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array{email: string, name?: string|null, phone?: string|null}  $owner
     */
    public function handle(array $details, array $owner, User $admin): Business
    {
        return DB::transaction(function () use ($details, $owner, $admin): Business {
            $business = Business::query()->create([
                ...$details,
                'status' => BusinessStatus::Pending,
            ]);

            $this->inviteMember->handle($business, $owner, Role::BUSINESS_OWNER, $admin);

            return $business;
        });
    }
}
