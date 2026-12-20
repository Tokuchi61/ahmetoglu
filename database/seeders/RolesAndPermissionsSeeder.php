<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->ensurePermission('panel.access');

        foreach (['users', 'roles', 'permissions'] as $resource) {
            foreach (['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete'] as $action) {
                $this->ensurePermission("{$resource}.{$action}");
            }
        }

        $this->call([PagePermissionsSeeder::class, SlidePermissionsSeeder::class, CatalogPermissionsSeeder::class, ProductToolPermissionsSeeder::class, PublicContentPermissionsSeeder::class, AnnouncementPermissionsSeeder::class, AnalyticsPermissionsSeeder::class]);

        $this->ensureRole(User::SUPER_ADMIN);

        foreach (['general', 'branding', 'contact', 'social_media', 'seo'] as $group) {
            foreach (['view', 'update'] as $action) {
                $this->ensurePermission("settings.{$group}.{$action}");
            }
        }
        $this->ensureRole('Admin')->givePermissionTo([
            'panel.access', 'users.viewAny', 'users.view', 'users.create', 'users.update', 'users.delete',
        ]);
        $this->ensureRole('Viewer')->givePermissionTo([
            'panel.access', 'users.viewAny', 'users.view',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function ensurePermission(string $name): Permission
    {
        $permission = Permission::withTrashed()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);

        if ($permission->trashed()) {
            $permission->restore();
        }

        return $permission;
    }

    private function ensureRole(string $name): Role
    {
        $role = Role::withTrashed()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);

        if ($role->trashed()) {
            $role->restore();
        }

        return $role;
    }
}
