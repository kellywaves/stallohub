<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PermissionFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * @property string $id
 * @property string $name
 * @property string $guard_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Role> $roles
 * @property-read Collection<int, User> $users
 *
 * @method static PermissionFactory factory($count = null, $state = [])
 */
final class Permission extends SpatiePermission
{
    /** @use HasFactory<PermissionFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * @return array<string, list<string>>
     */
    public static function defaultPermissions(): array
    {
        return [
            'users' => [
                'users:view',
                'users:create',
                'users:update',
                'users:delete',
            ],
            'roles' => [
                'roles:view',
                'roles:create',
                'roles:update',
                'roles:delete',
            ],
        ];
    }
}
