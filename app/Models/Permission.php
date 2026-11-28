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
     * Every permission the application knows about, grouped for display.
     *
     * @return array<string, list<string>>
     */
    public static function defaultPermissions(): array
    {
        return [
            ...self::platformPermissions(),
            ...self::businessPermissions(),
        ];
    }

    /**
     * Platform-wide administration. Only the super-admin holds these.
     *
     * @return array<string, list<string>>
     */
    public static function platformPermissions(): array
    {
        return [
            'users' => [...self::crud('users'), 'users:impersonate', 'users:status'],
            'roles' => self::crud('roles'),
        ];
    }

    /**
     * Permissions that apply inside a single business, granted through business roles.
     *
     * @return array<string, list<string>>
     */
    public static function businessPermissions(): array
    {
        return [
            'business' => ['business:update', 'business:payouts'],
            'members' => ['members:view', 'members:invite', 'members:update', 'members:remove'],
            'categories' => self::crud('categories'),
            'products' => self::crud('products'),
            'customers' => self::crud('customers'),
            'orders' => self::crud('orders'),
            'coupons' => self::crud('coupons'),
            'payments' => ['payments:view'],
            'broadcasts' => ['broadcasts:view', 'broadcasts:send'],
        ];
    }

    /**
     * @return list<string>
     */
    private static function crud(string $resource): array
    {
        return ["{$resource}:view", "{$resource}:create", "{$resource}:update", "{$resource}:delete"];
    }
}
