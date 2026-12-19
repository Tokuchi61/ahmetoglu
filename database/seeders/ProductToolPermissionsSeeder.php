<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

final class ProductToolPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['settings.product.view', 'settings.product.update', 'products.bulkUpdate'] as $name) {
            Permission::withTrashed()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
