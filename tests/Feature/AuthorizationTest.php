<?php

use App\Filament\Resources\Permissions\Pages\ManagePermissions;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('tr');
});

function createSuperAdmin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));

    return $user;
}

test('default roles and permissions can be seeded repeatedly without creating users', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->assertDatabaseCount('roles', 3);
    $this->assertDatabaseCount('permissions', 73);
    foreach (['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete'] as $ability) {
        $this->assertDatabaseHas('permissions', ['name' => 'slides.'.$ability, 'guard_name' => 'web']);
    }
    $this->assertDatabaseCount('users', 0);
    expect(Role::findByName('Admin')->hasPermissionTo('users.update'))->toBeTrue();
});

test('guests are redirected to the panel login', function () {
    $this->get('/admin/users')->assertRedirect('/admin/login');
});

test('authenticated users without panel access are forbidden', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

test('panel access does not grant access to resources', function (string $resource) {
    $user = User::factory()->create();
    $role = Role::findOrCreate('Panel user');
    $role->givePermissionTo(Permission::findOrCreate('panel.access'));
    $user->assignRole($role);

    $this->actingAs($user)->get("/admin/{$resource}")->assertForbidden();
})->with(['users', 'roles', 'permissions']);

test('resource policies grant only the requested CRUD ability', function (string $resource, string $model, string $ability) {
    $user = User::factory()->create();
    $role = Role::findOrCreate('Custom');
    $permission = Permission::findOrCreate("{$resource}.{$ability}");
    $role->givePermissionTo($permission);
    $user->assignRole($role);
    $record = match ($resource) {
        'users' => User::factory()->create(),
        'roles' => Role::findOrCreate('Target'),
        'permissions' => Permission::findOrCreate('target.view'),
    };
    $subject = in_array($ability, ['viewAny', 'create']) ? $model : $record;

    expect(Gate::forUser($user)->allows($ability, $subject))->toBeTrue();
    $role->revokePermissionTo($permission);
    $user->unsetRelation('roles')->unsetRelation('permissions');
    expect(Gate::forUser($user)->allows($ability, $subject))->toBeFalse();
})->with([
    ['users', User::class], ['roles', Role::class], ['permissions', Permission::class],
])->with(['viewAny', 'view', 'create', 'update', 'delete']);

test('super admins have unrestricted gates and can access every resource', function () {
    $user = createSuperAdmin();

    expect(Gate::forUser($user)->allows('unregistered.ability'))->toBeTrue();
    $this->actingAs($user);
    $this->get('/admin/users')->assertOk()->assertSee('Kullanıcılar');
    $this->get('/admin/roles')->assertOk()->assertSee('Roller');
    $this->get('/admin/permissions')->assertOk()->assertSee('İzinler');
});

test('super admins can create users and assign roles through the panel', function () {
    $this->actingAs(createSuperAdmin());
    $role = Role::findOrCreate('Editor');

    Livewire::test(ManageUsers::class)->callAction('create', data: [
        'name' => 'Yeni Kullanıcı', 'email' => 'new@example.test',
        'password' => 'strong-password-123', 'roles' => [$role->id],
    ])->assertHasNoFormErrors()->assertNotified();

    $user = User::where('email', 'new@example.test')->sole();
    expect($user->hasRole('Editor'))->toBeTrue();
    expect(Hash::check('strong-password-123', $user->password))->toBeTrue();
});

test('super admins can create roles and synchronize permissions through the panel', function () {
    $this->actingAs(createSuperAdmin());
    $permission = Permission::findOrCreate('users.view');
    $replacement = Permission::findOrCreate('users.update');

    Livewire::test(CreateRole::class)->fillForm([
        'name' => 'Editor', 'permission_groups.users' => [$permission->id],
    ])->call('create')->assertHasNoFormErrors()->assertNotified();
    $role = Role::findByName('Editor');
    expect($role->hasPermissionTo('users.view'))->toBeTrue();

    Livewire::test(EditRole::class, ['record' => $role->id])->fillForm([
        'name' => 'Updated Editor', 'permission_groups.users' => [$replacement->id],
    ])->call('save')->assertHasNoFormErrors()->assertNotified();

    expect($role->fresh()->hasPermissionTo('users.view'))->toBeFalse();
    expect($role->fresh()->hasPermissionTo('users.update'))->toBeTrue();
    $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => 'Updated Editor']);
});

test('super admins can create update and delete permissions through the panel', function () {
    $this->actingAs(createSuperAdmin());

    Livewire::test(ManagePermissions::class)->callAction('create', data: ['name' => 'reports.view'])
        ->assertHasNoFormErrors()->assertNotified();
    $permission = Permission::findByName('reports.view');
    Livewire::test(ManagePermissions::class)->callAction(TestAction::make('edit')->table($permission), data: ['name' => 'reports.update'])
        ->assertHasNoFormErrors()->assertNotified();
    $this->assertDatabaseHas('permissions', ['id' => $permission->id, 'name' => 'reports.update']);

    Livewire::test(ManagePermissions::class)->callAction(TestAction::make('delete')->table($permission))->assertNotified();

    $this->assertSoftDeleted($permission);
});

test('validation errors are Turkish and invalid users are not saved', function () {
    $this->actingAs(createSuperAdmin());

    Livewire::test(ManageUsers::class)->callAction('create', data: [
        'name' => '', 'email' => 'invalid', 'password' => 'short',
    ])->assertHasFormErrors(['name' => 'required', 'email' => 'email', 'password' => 'min'])
        ->assertHasFormErrors(['name' => 'ad soyad alanı zorunludur.'])->assertNotNotified();

    $this->assertDatabaseCount('users', 1);
});

test('ordinary admins cannot edit super admins or change role assignments', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $superAdmin = createSuperAdmin();
    $admin = User::factory()->create()->assignRole('Admin');
    $target = User::factory()->create()->assignRole('Viewer');
    $this->actingAs($admin);

    expect(Gate::allows('update', $superAdmin))->toBeFalse();
    expect(Gate::allows('users.assignRoles'))->toBeFalse();
    expect(fn () => UserResource::saveUser(['name' => 'Changed', 'roles' => [Role::findByName(User::SUPER_ADMIN)->id]], $target))
        ->toThrow(AuthorizationException::class);

    expect($target->fresh()->hasRole('Viewer'))->toBeTrue();
    expect($target->fresh()->hasRole(User::SUPER_ADMIN))->toBeFalse();
});

test('ordinary admins can edit user details without losing existing roles', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create()->assignRole('Admin');
    $target = User::factory()->create()->assignRole('Viewer');
    $password = $target->password;
    $this->actingAs($admin);

    Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($target), data: [
        'name' => 'Düzenlenen Kullanıcı', 'email' => $target->email, 'password' => '',
    ])->assertHasNoFormErrors()->assertNotified();

    expect($target->fresh()->hasRole('Viewer'))->toBeTrue();
    expect($target->fresh()->password)->toBe($password);
    $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Düzenlenen Kullanıcı']);
});

test('viewers cannot submit write actions', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $viewer = User::factory()->create()->assignRole('Viewer');
    $this->actingAs($viewer);

    Livewire::test(ManageUsers::class)->assertActionHidden('create');
    expect(fn () => UserResource::saveUser(['name' => 'Forbidden', 'email' => 'forbidden@example.test']))
        ->toThrow(AuthorizationException::class);

    $this->assertDatabaseCount('users', 1);
});

test('role managers cannot assign permissions to themselves', function () {
    $user = User::factory()->create();
    $role = Role::findOrCreate('Role manager');
    $role->givePermissionTo(Permission::findOrCreate('roles.update'));
    $user->assignRole($role);
    $this->actingAs($user);

    expect(fn () => RoleResource::saveRole(['permissions' => []], $role))->toThrow(AuthorizationException::class);

    expect($role->fresh()->hasPermissionTo('roles.update'))->toBeTrue();
});

test('super admin roles cannot be deleted and memberships remain intact', function () {
    $admin = createSuperAdmin();
    $role = Role::findByName(User::SUPER_ADMIN);

    expect(Gate::forUser($admin)->allows('delete', $role))->toBeFalse();
    expect(fn () => $role->delete())->toThrow(ValidationException::class);

    $this->assertModelExists($role);
    expect($admin->fresh()->hasRole(User::SUPER_ADMIN))->toBeTrue();
});

test('super admin role names and guards cannot be changed', function (array $attributes) {
    $admin = createSuperAdmin();
    $role = Role::findByName(User::SUPER_ADMIN);

    expect(fn () => $role->update($attributes))->toThrow(ValidationException::class);

    $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => User::SUPER_ADMIN, 'guard_name' => 'web']);
    expect($admin->fresh()->can('panel.access'))->toBeTrue();
})->with([['attributes' => ['name' => 'Renamed']], ['attributes' => ['guard_name' => 'api']]]);

test('the last super admin cannot be deleted or demoted', function (string $operation) {
    $admin = createSuperAdmin();

    expect(fn () => match ($operation) {
        'delete' => $admin->delete(),
        'remove' => $admin->removeRole(User::SUPER_ADMIN),
        'sync' => $admin->syncRoles([]),
    })->toThrow(ValidationException::class);

    $this->assertModelExists($admin);
    expect($admin->fresh()->hasRole(User::SUPER_ADMIN))->toBeTrue();
})->with(['delete', 'remove', 'sync']);

test('the panel rejects removing the last super admin role and rolls back other edits', function () {
    $admin = createSuperAdmin();
    $this->actingAs($admin);

    Livewire::test(ManageUsers::class)->callAction(TestAction::make('edit')->table($admin), data: [
        'name' => 'Changed', 'email' => $admin->email, 'password' => '', 'roles' => [],
    ])->assertHasFormErrors(['roles']);

    expect($admin->fresh()->name)->toBe($admin->name);
    expect($admin->fresh()->hasRole(User::SUPER_ADMIN))->toBeTrue();
});

test('a super admin can be demoted or deleted when another remains', function () {
    $first = createSuperAdmin();
    $second = createSuperAdmin();
    $third = createSuperAdmin();

    $first->syncRoles([]);
    $third->delete();

    expect($first->fresh()->hasRole(User::SUPER_ADMIN))->toBeFalse();
    $this->assertSoftDeleted($third);
    expect($second->fresh()->can('panel.access'))->toBeTrue();
});

test('protected assignment gates cannot be bypassed by a permission with the same name', function (string $ability) {
    $user = User::factory()->create();
    $role = Role::factory()->create();
    $role->givePermissionTo(Permission::findOrCreate($ability));
    $user->assignRole($role);

    expect(Gate::forUser($user)->allows($ability))->toBeFalse();
})->with(['users.assignRoles', 'roles.assignPermissions']);

test('the panel hides deletion of protected roles and the last super admin', function () {
    $admin = createSuperAdmin();
    $this->actingAs($admin);

    Livewire::test(ManageUsers::class)->assertActionHidden(TestAction::make('delete')->table($admin));
    Livewire::test(ManageRoles::class)->assertActionHidden(TestAction::make('delete')->table(Role::findByName(User::SUPER_ADMIN)));
});

test('ordinary users and roles can be deleted through authorized panel actions', function () {
    $admin = createSuperAdmin();
    $target = User::factory()->create();
    $role = Role::factory()->create();
    $target->assignRole($role);
    $this->actingAs($admin);

    Livewire::test(ManageUsers::class)->callAction(TestAction::make('delete')->table($target))->assertNotified();
    Livewire::test(ManageRoles::class)->callAction(TestAction::make('delete')->table($role))->assertNotified();

    $this->assertSoftDeleted($target);
    $this->assertSoftDeleted($role);
    $this->assertDatabaseHas('model_has_roles', ['model_id' => $target->id, 'role_id' => $role->id]);
});

test('role permission changes immediately affect authorization', function () {
    $admin = createSuperAdmin();
    $user = User::factory()->create();
    $role = Role::factory()->create();
    $permission = Permission::findOrCreate('users.update');
    $role->givePermissionTo($permission);
    $user->assignRole($role);
    expect($user->can('users.update'))->toBeTrue();
    $this->actingAs($admin);

    RoleResource::saveRole(['permissions' => []], $role);

    expect($user->fresh()->can('users.update'))->toBeFalse();
});

test('admin resources only expose web guard roles and permissions', function () {
    $this->actingAs(createSuperAdmin());
    $role = Role::factory()->create(['guard_name' => 'api']);
    $permission = Permission::findOrCreate('api.view', 'api');

    Livewire::test(ManageRoles::class)->assertCanNotSeeTableRecords([$role]);
    Livewire::test(ManagePermissions::class)->assertCanNotSeeTableRecords([$permission]);
});

test('duplicate permission identifiers are rejected with a Turkish validation message', function () {
    $this->actingAs(createSuperAdmin());
    Permission::findOrCreate('reports.view');

    Livewire::test(ManagePermissions::class)->callAction('create', data: ['name' => 'reports.view'])
        ->assertHasFormErrors(['name' => 'unique'])
        ->assertHasFormErrors(['name' => 'Bu izin tanımlayıcısı zaten kullanılıyor.']);

    $this->assertDatabaseCount('permissions', 1);
});
