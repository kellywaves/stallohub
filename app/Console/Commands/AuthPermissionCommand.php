<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Permission;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('auth:permission {model : The model to manage permissions for (users, roles, profiles)} {--remove : Remove the permissions instead of creating them}')]
#[Description('Create or remove default permissions for a model')]
final class AuthPermissionCommand extends Command
{
    public function handle(): int
    {
        $model = $this->argument('model');

        if (! array_key_exists($model, Permission::defaultPermissions())) {
            $this->error("No default permissions defined for model: {$model}");

            return self::FAILURE;
        }

        $permissions = Permission::defaultPermissions()[$model];

        if ($this->option('remove')) {
            $this->removePermissions($model, $permissions);
        } else {
            $this->createPermissions($model, $permissions);
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $permissions
     */
    private function createPermissions(string $model, array $permissions): void
    {
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
            $this->info("Created permission: {$permission}");
        }

        $this->newLine();
        $this->components->info("All {$model} permissions have been created.");
    }

    /**
     * @param  list<string>  $permissions
     */
    private function removePermissions(string $model, array $permissions): void
    {
        foreach ($permissions as $permission) {
            $perm = Permission::query()
                ->where('name', $permission)
                ->where('guard_name', 'web')
                ->first();

            if ($perm) {
                $perm->delete();
                $this->info("Deleted permission: {$permission}");
            } else {
                $this->warn("Permission not found: {$permission}");
            }
        }

        $this->newLine();
        $this->components->info("All {$model} permissions have been removed.");
    }
}
