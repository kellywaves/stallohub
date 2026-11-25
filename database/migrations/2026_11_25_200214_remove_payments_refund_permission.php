<?php

declare(strict_types=1);

use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

/**
 * Refunds are now sent by StalloHub and recorded by super-admins, so businesses lose the
 * payments:refund permission. Deleting it also detaches it from every role.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Permission::query()->where('name', 'payments:refund')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations. Run the RoleSeeder afterwards to give roles the permission back.
     */
    public function down(): void
    {
        Permission::findOrCreate('payments:refund', 'web');
    }
};
