<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('panel.access', 'web');

        foreach (['users', 'roles', 'permissions'] as $resource) {
            foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $action) {
                Permission::findOrCreate("{$resource}.{$action}", 'web');
            }
        }

        Role::findOrCreate(User::SUPER_ADMIN, 'web');

        foreach (['general', 'branding', 'contact', 'social_media', 'seo'] as $group) {
            foreach (['view', 'update'] as $action) {
                Permission::findOrCreate("settings.{$group}.{$action}", 'web');
            }
        }
        Role::findOrCreate('Admin', 'web')->givePermissionTo([
            'panel.access', 'users.viewAny', 'users.view', 'users.create', 'users.update', 'users.delete',
        ]);
        Role::findOrCreate('Viewer', 'web')->givePermissionTo([
            'panel.access', 'users.viewAny', 'users.view',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
