<?php

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('tr');
});

test('role actions link to dedicated pages', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    $role = Role::factory()->create();
    Livewire::test(ManageRoles::class)
        ->assertActionHasUrl('create', RoleResource::getUrl('create'))
        ->assertActionHasUrl(TestAction::make('edit')->table($role), RoleResource::getUrl('edit', ['record' => $role]));
    $this->get(RoleResource::getUrl('create'))->assertOk();
    $this->get(RoleResource::getUrl('edit', ['record' => $role]))->assertOk();
});

test('categorized permissions load and save independently', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    $users = Permission::findOrCreate('users.view');
    $seo = Permission::findOrCreate('settings.seo.view');
    $role = Role::factory()->create()->givePermissionTo([$users, $seo]);
    Livewire::test(EditRole::class, ['record' => $role->id])
        ->assertSee('Kullanıcı yönetimi')->assertSee('SEO Ayarları')
        ->assertFormSet(['permission_groups.users' => [$users->id], 'permission_groups.settings_seo' => [$seo->id]])
        ->fillForm(['permission_groups.users' => []])->call('save')->assertHasNoFormErrors()->assertNotified();
    expect($role->fresh()->hasPermissionTo($users))->toBeFalse();
    expect($role->fresh()->hasPermissionTo($seo))->toBeTrue();
});

test('role pages reject insufficient permissions', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('panel.access'));
    $role = Role::factory()->create();
    $this->actingAs($user);
    $this->get(RoleResource::getUrl('create'))->assertForbidden();
    $this->get(RoleResource::getUrl('edit', ['record' => $role]))->assertForbidden();
});

test('editors without assignment rights preserve existing permissions', function () {
    $user = User::factory()->create();
    foreach (['panel.access', 'roles.viewAny', 'roles.update'] as $name) {
        $user->givePermissionTo(Permission::findOrCreate($name));
    }
    $permission = Permission::findOrCreate('users.view');
    $role = Role::factory()->create()->givePermissionTo($permission);
    $this->actingAs($user);
    Livewire::test(EditRole::class, ['record' => $role->id])
        ->assertDontSee('Rol izinleri')->fillForm(['name' => 'Changed role'])
        ->call('save')->assertHasNoFormErrors();
    expect($role->fresh()->name)->toBe('Changed role');
    expect($role->fresh()->hasPermissionTo($permission))->toBeTrue();
});

test('creation rejects invalid names and permissions from other guards', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    Permission::findOrCreate('users.view');
    $api = Permission::findOrCreate('users.view', 'api');
    Livewire::test(CreateRole::class)->fillForm(['name' => ''])->call('create')->assertHasFormErrors(['name' => 'required']);
    Livewire::test(CreateRole::class)->fillForm(['name' => 'Invalid', 'permission_groups.users' => [$api->id]])
        ->call('create')->assertHasFormErrors();
    $this->assertDatabaseMissing('roles', ['name' => 'Invalid']);
});

test('edit pages do not expose other guards or deleted records', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    $api = Role::factory()->create(['guard_name' => 'api']);
    $deleted = Role::factory()->create();
    $deleted->delete();
    $this->get(RoleResource::getUrl('edit', ['record' => $api]))->assertNotFound();
    $this->get(RoleResource::getUrl('edit', ['record' => $deleted]))->assertNotFound();
});
