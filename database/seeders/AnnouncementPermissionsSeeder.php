<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class AnnouncementPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $ability) {
            $permission = Permission::withTrashed()->firstOrCreate(['name' => 'announcements.'.$ability, 'guard_name' => 'web']);
            if ($permission->trashed()) {
                $permission->restore();
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
