<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

final class PublicContentPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['catalogs', 'references'] as $resource) {
            foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $action) {
                Permission::withTrashed()->firstOrCreate(['name' => $resource.'.'.$action, 'guard_name' => 'web']);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
