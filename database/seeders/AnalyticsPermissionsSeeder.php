<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class AnalyticsPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::withTrashed()->firstOrCreate(['name' => 'analytics.view', 'guard_name' => 'web']);
        if ($permission->trashed()) {
            $permission->restore();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
