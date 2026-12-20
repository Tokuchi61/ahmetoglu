<?php

use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Resources\Catalogs\Pages\ListCatalogs;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Permissions\Pages\ManagePermissions;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\References\Pages\ListReferences;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Filament\Resources\Slides\Pages\ListSlides;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Catalog;
use App\Models\Permission;
use App\Models\Reference;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('tr');
});

function resourceTableAdmin(): User
{
    return User::factory()->create(['name' => 'Z Yönetici', 'email' => 'z-admin@example.test'])
        ->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
}

dataset('resource table pages', [
    'announcements' => [ListAnnouncements::class, 'title'],
    'catalogs' => [ListCatalogs::class, 'sort_order'],
    'references' => [ListReferences::class, 'sort_order'],
    'slides' => [ListSlides::class, 'sort_order'],
    'products' => [ListProducts::class, 'name'],
    'categories' => [ListCategories::class, 'name'],
    'pages' => [ListPages::class, 'slug'],
    'users' => [ManageUsers::class, 'email'],
    'roles' => [ManageRoles::class, 'permissions_count'],
    'permissions' => [ManagePermissions::class, 'roles_count'],
]);

test('column visibility and order persist per table and can be reset', function (string $page, string $column) {
    $this->actingAs(resourceTableAdmin());
    $component = Livewire::test($page)->assertSee('Sütunlar')->assertSee('Filtreler');
    $original = $component->get('tableColumns');
    $columns = array_reverse($original);

    foreach ($columns as &$state) {
        if ($state['name'] === $column) {
            $state['isToggled'] = false;
        }
    }
    unset($state);

    $component->call('applyTableColumnManager', $columns, true);
    expect($component->instance()->isTableColumnToggledHidden($column))->toBeTrue();
    $reloaded = Livewire::test($page);
    expect($reloaded->instance()->isTableColumnToggledHidden($column))->toBeTrue();
    expect(array_column($reloaded->get('tableColumns'), 'name'))->toBe(array_column($columns, 'name'));

    $reloaded->call('resetTableColumnManager');
    $reset = Livewire::test($page);
    expect($reset->instance()->isTableColumnToggledHidden($column))->toBeFalse();
    expect(array_column($reset->get('tableColumns'), 'name'))->toBe(array_column($original, 'name'));
})->with('resource table pages');

test('column preferences do not spill into another resource', function () {
    $this->actingAs(resourceTableAdmin());
    $users = Livewire::test(ManageUsers::class);
    $columns = $users->get('tableColumns');

    foreach ($columns as &$state) {
        if ($state['name'] === 'name') {
            $state['isToggled'] = false;
        }
    }
    unset($state);

    $users->call('applyTableColumnManager', $columns);

    expect(Livewire::test(ManageRoles::class)->instance()->isTableColumnToggledHidden('name'))->toBeFalse();
    expect(Livewire::test(ManagePermissions::class)->instance()->isTableColumnToggledHidden('name'))->toBeFalse();
});

test('users can be filtered by roles and verification and reset after a reload', function () {
    $this->actingAs(resourceTableAdmin());
    $role = Role::factory()->create();
    $verified = User::factory()->create()->assignRole($role);
    $unverified = User::factory()->unverified()->create()->assignRole($role);
    $other = User::factory()->create();

    Livewire::test(ManageUsers::class)->filterTable('roles', [$role->id])
        ->filterTable('email_verified_at', true)->assertCanSeeTableRecords([$verified])
        ->assertCanNotSeeTableRecords([$unverified, $other]);
    $reloaded = Livewire::test(ManageUsers::class)->assertCanSeeTableRecords([$verified])
        ->assertCanNotSeeTableRecords([$unverified, $other]);
    $reloaded->filterTable('email_verified_at', false)->assertCanSeeTableRecords([$unverified])
        ->assertCanNotSeeTableRecords([$verified, $other])
        ->resetTableFilters()->assertCanSeeTableRecords([$verified, $unverified, $other]);

    Livewire::test(ManageUsers::class)->assertCanSeeTableRecords([$verified, $unverified, $other]);
});

test('roles can be filtered by permissions and user assignment without leaking other guards', function () {
    $this->actingAs(resourceTableAdmin());
    $permission = Permission::findOrCreate('reports.view', 'web');
    $assigned = Role::factory()->create()->givePermissionTo($permission);
    $unassigned = Role::factory()->create()->givePermissionTo($permission);
    $other = Role::factory()->create();
    $apiRole = Role::factory()->create(['guard_name' => 'api']);
    User::factory()->create()->assignRole($assigned);

    Livewire::test(ManageRoles::class)->filterTable('permissions', [$permission->id])
        ->filterTable('has_users', true)->assertCanSeeTableRecords([$assigned])
        ->assertCanNotSeeTableRecords([$unassigned, $other, $apiRole]);
    $reloaded = Livewire::test(ManageRoles::class)->assertCanSeeTableRecords([$assigned])
        ->assertCanNotSeeTableRecords([$unassigned, $other, $apiRole]);
    $reloaded->filterTable('has_users', false)->assertCanSeeTableRecords([$unassigned])
        ->assertCanNotSeeTableRecords([$assigned, $other, $apiRole])
        ->resetTableFilters()->assertCanSeeTableRecords([$assigned, $unassigned, $other])->assertCanNotSeeTableRecords([$apiRole]);

    Livewire::test(ManageRoles::class)->assertCanSeeTableRecords([$assigned, $unassigned, $other])->assertCanNotSeeTableRecords([$apiRole]);
});

test('permissions can be filtered by group and role assignment and reset without leaking other guards', function () {
    $this->actingAs(resourceTableAdmin());
    $assigned = Permission::findOrCreate('settings.general.view', 'web');
    $unassigned = Permission::findOrCreate('settings.seo.view', 'web');
    $other = Permission::findOrCreate('users.view', 'web');
    $apiPermission = Permission::findOrCreate('settings.general.view', 'api');
    Role::factory()->create()->givePermissionTo($assigned);

    Livewire::test(ManagePermissions::class)->filterTable('resource', 'settings')
        ->filterTable('has_roles', true)->assertCanSeeTableRecords([$assigned])
        ->assertCanNotSeeTableRecords([$unassigned, $other, $apiPermission]);
    $reloaded = Livewire::test(ManagePermissions::class)->assertCanSeeTableRecords([$assigned])
        ->assertCanNotSeeTableRecords([$unassigned, $other, $apiPermission]);
    $reloaded->filterTable('has_roles', false)->assertCanSeeTableRecords([$unassigned])
        ->assertCanNotSeeTableRecords([$assigned, $other, $apiPermission])
        ->resetTableFilters()->assertCanSeeTableRecords([$assigned, $unassigned, $other])->assertCanNotSeeTableRecords([$apiPermission]);

    Livewire::test(ManagePermissions::class)->assertCanSeeTableRecords([$assigned, $unassigned, $other])->assertCanNotSeeTableRecords([$apiPermission]);
});

test('filters do not spill into another resource', function () {
    $this->actingAs(resourceTableAdmin());
    $role = Role::factory()->create();
    $user = User::factory()->unverified()->create();
    $permission = Permission::findOrCreate('reports.view');

    Livewire::test(ManageUsers::class)->filterTable('email_verified_at', true);

    Livewire::test(ManageRoles::class)->assertCanSeeTableRecords([$role]);
    Livewire::test(ManagePermissions::class)->assertCanSeeTableRecords([$permission]);
    Livewire::test(ManageUsers::class)->assertCanNotSeeTableRecords([$user]);
});

test('users can be sorted by name email and creation time', function () {
    $this->actingAs(resourceTableAdmin());
    $first = User::factory()->create(['name' => 'A Kullanıcı', 'email' => 'a@example.test', 'created_at' => '2024-01-01']);
    $second = User::factory()->create(['name' => 'B Kullanıcı', 'email' => 'b@example.test', 'created_at' => '2025-01-01']);

    Livewire::test(ManageUsers::class)->sortTable('name')->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->sortTable('email', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->sortTable('created_at')->assertCanSeeTableRecords([$first, $second], inOrder: true);
});

test('role counts and names can be sorted using their actual query values', function () {
    $this->actingAs(resourceTableAdmin());
    $first = Role::factory()->create(['name' => 'A Rol']);
    $second = Role::factory()->create(['name' => 'B Rol']);
    $first->givePermissionTo(Permission::findOrCreate('reports.view'));
    $second->givePermissionTo([Permission::findOrCreate('reports.view'), Permission::findOrCreate('reports.update')]);
    User::factory()->count(2)->create()->each(fn (User $user) => $user->assignRole($second));

    Livewire::test(ManageRoles::class)->sortTable('name')->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->sortTable('permissions_count', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->sortTable('users_count', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->assertTableColumnStateSet('permissions_count', 2, $second)->assertTableColumnStateSet('users_count', 2, $second);
});

test('permissions sort by identifier and role count and show Turkish settings labels', function () {
    $this->actingAs(resourceTableAdmin());
    $first = Permission::findOrCreate('settings.general.view');
    $second = Permission::findOrCreate('settings.seo.update');
    Role::factory()->create()->givePermissionTo($second);
    Role::factory()->create()->givePermissionTo($second);

    Livewire::test(ManagePermissions::class)->sortTable('name')->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->sortTable('identifier', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->sortTable('roles_count', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->assertTableColumnStateSet('roles_count', 2, $second)
        ->assertTableColumnFormattedStateSet('name', 'Genel Ayarlar: Görüntüleme', $first)
        ->assertTableColumnFormattedStateSet('name', 'SEO Ayarları: Güncelleme', $second);
});

test('katalog kaynak filtresi ve referans ana sayfa filtresi yeniden açılışta korunur', function () {
    $this->actingAs(resourceTableAdmin());
    $catalog = Catalog::factory()->create(['source' => 'url', 'sort_order' => 2]);
    $other = Catalog::factory()->create(['source' => 'upload', 'sort_order' => 1]);
    Livewire::test(ListCatalogs::class)->filterTable('source', 'url')
        ->assertCanSeeTableRecords([$catalog])->assertCanNotSeeTableRecords([$other]);
    Livewire::test(ListCatalogs::class)
        ->assertCanSeeTableRecords([$catalog])->assertCanNotSeeTableRecords([$other])
        ->resetTableFilters()->sortTable('sort_order')->assertCanSeeTableRecords([$other, $catalog], inOrder: true);
    $shown = Reference::factory()->create(['show_on_home' => true]);
    $hidden = Reference::factory()->create(['show_on_home' => false]);
    Livewire::test(ListReferences::class)->filterTable('show_on_home', true)
        ->assertCanSeeTableRecords([$shown])->assertCanNotSeeTableRecords([$hidden]);
    Livewire::test(ListReferences::class)
        ->assertCanSeeTableRecords([$shown])->assertCanNotSeeTableRecords([$hidden])
        ->resetTableFilters()->assertCanSeeTableRecords([$shown, $hidden]);
});
