<?php

namespace Database\Seeders;

use App\Models\Users\Permission;
use App\Models\Users\Role;
use App\Support\Authorization\PermissionCatalog;
use App\Support\Authorization\SystemRoleCatalog;
use Illuminate\Database\Seeder;

class AuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::all() as $slug => $definition) {
            Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $definition['label']],
            );
        }

        $defaultPermissions = SystemRoleCatalog::defaultPermissions();
        $defaultPermissions[SystemRoleCatalog::STAFF][] = PermissionCatalog::TRAINING_CHECKLISTS_EDIT;

        foreach (SystemRoleCatalog::all() as $slug => $name) {
            $role = Role::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'secure' => 1],
            );
            $role->permissions()->syncWithoutDetaching(
                Permission::query()->whereIn('slug', $defaultPermissions[$slug])->pluck('id'),
            );
        }

        $checklistEditor = Role::query()->firstOrCreate(
            ['slug' => PermissionCatalog::TRAINING_CHECKLISTS_EDIT],
            ['name' => 'Checklist Editor'],
        );
        $checklistEditor->permissions()->syncWithoutDetaching(
            Permission::query()->whereIn('slug', [
                PermissionCatalog::TRAINING_MANAGE,
                PermissionCatalog::TRAINING_CHECKLISTS_EDIT,
            ])->pluck('id'),
        );
    }
}
