<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property string $id
 * @property string $name
 * @property string $guard_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Permission> $permissions
 * @property-read Collection<int, User> $users
 *
 * @method static RoleFactory factory($count = null, $state = [])
 */
#[Fillable(['name', 'guard_name'])]
final class Role extends SpatieRole
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    use HasUuids;

    public const string SUPER_ADMIN = 'super-admin';

    public const string BUSINESS_OWNER = 'business-owner';

    public const string BUSINESS_ADMIN = 'business-admin';

    public const string STAFF = 'staff';

    /**
     * Roles a business can hand out to its own staff. Ownership is only granted through admin onboarding.
     *
     * @return list<string>
     */
    public static function assignableInBusiness(): array
    {
        return [self::BUSINESS_ADMIN, self::STAFF];
    }

    /**
     * The permissions each business role grants inside its business.
     *
     * @return array<string, list<string>>
     */
    public static function businessRolePermissions(): array
    {
        $all = collect(Permission::businessPermissions());

        return [
            self::BUSINESS_OWNER => $all->flatten()->values()->all(),
            // Where the money goes is the owner's decision alone, so admins do not get business:payouts.
            self::BUSINESS_ADMIN => $all->except('members')->flatten()
                ->reject(fn (string $permission): bool => $permission === 'business:payouts')
                ->merge(['members:view', 'members:invite'])
                ->values()
                ->all(),
            self::STAFF => [
                'categories:view',
                'products:view',
                'customers:view',
                'customers:create',
                'orders:view',
                'orders:create',
                'orders:update',
            ],
        ];
    }
}
