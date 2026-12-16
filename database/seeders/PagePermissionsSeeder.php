<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class PagePermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete'] as $ability) {
            $permission = Permission::withTrashed()->firstOrCreate(['name' => 'pages.'.$ability, 'guard_name' => 'web']);
            if ($permission->trashed()) {
                $permission->restore();
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
