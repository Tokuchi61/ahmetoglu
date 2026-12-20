<?php

use App\Filament\Resources\Permissions\Pages\ManagePermissions;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('tr');
});

/** @param array<string> $permissions */
function softDeleteActor(array $permissions = [], bool $superAdmin = false): User
{
    $user = User::factory()->create();

    if ($superAdmin) {
        $user->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    }

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    return $user;
}

dataset('soft delete resources', [
    'users' => [ManageUsers::class, User::class, 'users'],
    'roles' => [ManageRoles::class, Role::class, 'roles'],
    'permissions' => [ManagePermissions::class, Permission::class, 'permissions'],
]);

test('native delete actions retain records and the trash filter supports all three states', function (string $page, string $model, string $resource) {
    $this->actingAs(softDeleteActor(superAdmin: true));
    $deleted = $model::factory()->create();
    $active = $model::factory()->create();

    $component = Livewire::test($page)->callAction(TestAction::make('delete')->table($deleted))->assertNotified();

    $this->assertSoftDeleted($deleted);
    $component->assertCanSeeTableRecords([$active])->assertCanNotSeeTableRecords([$deleted])
        ->filterTable('trashed', true)->assertCanSeeTableRecords([$active, $deleted])
        ->filterTable('trashed', false)->assertCanSeeTableRecords([$deleted])->assertCanNotSeeTableRecords([$active]);
    Livewire::test($page)->assertCanSeeTableRecords([$deleted])->assertCanNotSeeTableRecords([$active])
        ->resetTableFilters()->assertCanSeeTableRecords([$active])->assertCanNotSeeTableRecords([$deleted]);
})->with('soft delete resources');

test('restore permissions allow the native restore action without granting force delete', function (string $page, string $model, string $resource) {
    $actor = softDeleteActor(['panel.access', "{$resource}.viewAny", "{$resource}.restore"]);
    $target = $model::factory()->create();
    $target->delete();
    $this->actingAs($actor);

    expect(Gate::allows('restore', $target))->toBeTrue();
    expect(Gate::allows('forceDelete', $target))->toBeFalse();
    Livewire::test($page)->filterTable('trashed', false)
        ->assertActionHidden(TestAction::make('forceDelete')->table($target))
        ->callAction(TestAction::make('restore')->table($target))->assertNotified();

    $this->assertNotSoftDeleted($target);
    expect($model::find($target->id))->not->toBeNull();
})->with('soft delete resources');

test('force delete permissions allow only the native permanent delete action', function (string $page, string $model, string $resource) {
    $actor = softDeleteActor(['panel.access', "{$resource}.viewAny", "{$resource}.forceDelete"]);
    $target = $model::factory()->create();
    $target->delete();
    $this->actingAs($actor);

    expect(Gate::allows('forceDelete', $target))->toBeTrue();
    expect(Gate::allows('restore', $target))->toBeFalse();
    Livewire::test($page)->filterTable('trashed', false)
        ->assertActionHidden(TestAction::make('restore')->table($target))
        ->callAction(TestAction::make('forceDelete')->table($target))->assertNotified();

    $this->assertModelMissing($target);
    expect($model::withTrashed()->find($target->id))->toBeNull();
})->with('soft delete resources');

test('delete permission cannot restore or permanently delete trashed records', function (string $page, string $model, string $resource) {
    $actor = softDeleteActor(['panel.access', "{$resource}.viewAny", "{$resource}.delete"]);
    $target = $model::factory()->create();
    $target->delete();
    $this->actingAs($actor);

    expect(Gate::allows('restore', $target))->toBeFalse();
    expect(Gate::allows('forceDelete', $target))->toBeFalse();
    $component = Livewire::test($page)->filterTable('trashed', false)
        ->assertActionHidden(TestAction::make('restore')->table($target))
        ->assertActionHidden(TestAction::make('forceDelete')->table($target));
    $component->call('mountAction', 'forceDelete', [], ['table' => true, 'recordKey' => $target->id])
        ->call('callMountedAction');

    $this->assertSoftDeleted($target);
    expect($model::withTrashed()->find($target->id))->not->toBeNull();
    expect($component->get('mountedActions'))->toBeEmpty();
})->with('soft delete resources');

test('recovery actions cannot target active records', function (string $page, string $model, string $resource) {
    $this->actingAs(softDeleteActor(superAdmin: true));
    $target = $model::factory()->create();

    Livewire::test($page)->assertActionHidden(TestAction::make('restore')->table($target))
        ->assertActionHidden(TestAction::make('forceDelete')->table($target));

    $this->assertNotSoftDeleted($target);
})->with('soft delete resources');

test('API guard records stay outside the trash views', function (string $page, string $model) {
    $this->actingAs(softDeleteActor(superAdmin: true));
    $target = $model::factory()->create(['guard_name' => 'api']);
    $target->delete();

    Livewire::test($page)->filterTable('trashed', true)->assertCanNotSeeTableRecords([$target])
        ->filterTable('trashed', false)->assertCanNotSeeTableRecords([$target]);

    Livewire::test($page)->filterTable('trashed', true)
        ->call('mountAction', 'forceDelete', [], ['table' => true, 'recordKey' => $target->id])
        ->call('callMountedAction');

    $this->assertSoftDeleted($target);
})->with([
    [ManageRoles::class, Role::class],
    [ManagePermissions::class, Permission::class],
]);

test('user role and direct permission assignments survive deletion and restoration but are removed on force delete', function () {
    $role = Role::factory()->create();
    $permission = Permission::factory()->create();
    $user = User::factory()->create()->assignRole($role)->givePermissionTo($permission);

    $user->delete();

    $this->assertSoftDeleted($user);
    $this->assertDatabaseHas('model_has_roles', ['model_id' => $user->id, 'role_id' => $role->id]);
    $this->assertDatabaseHas('model_has_permissions', ['model_id' => $user->id, 'permission_id' => $permission->id]);
    $user->restore();
    expect($user->fresh()->hasRole($role))->toBeTrue();
    expect($user->fresh()->can($permission->name))->toBeTrue();

    $user->delete();
    $user->forceDelete();
    $this->assertModelMissing($user);
    $this->assertDatabaseMissing('model_has_roles', ['model_id' => $user->id]);
    $this->assertDatabaseMissing('model_has_permissions', ['model_id' => $user->id]);
});

test('deleted roles stop granting permissions and regain their preserved assignments on restore', function () {
    $permission = Permission::factory()->create();
    $role = Role::factory()->create()->givePermissionTo($permission);
    $user = User::factory()->create()->assignRole($role);
    expect($user->can($permission->name))->toBeTrue();

    $role->delete();

    expect($user->fresh()->can($permission->name))->toBeFalse();
    $this->assertDatabaseHas('role_has_permissions', ['role_id' => $role->id, 'permission_id' => $permission->id]);
    $role->restore();
    expect($user->fresh()->can($permission->name))->toBeTrue();
    $role->delete();
    $role->forceDelete();
    $this->assertDatabaseMissing('role_has_permissions', ['role_id' => $role->id]);
    $this->assertDatabaseMissing('model_has_roles', ['role_id' => $role->id]);
});

test('deleted permissions stop granting access and restoration refreshes authorization caches', function () {
    $permission = Permission::factory()->create();
    $role = Role::factory()->create()->givePermissionTo($permission);
    $user = User::factory()->create()->assignRole($role);
    expect($user->can($permission->name))->toBeTrue();

    $permission->delete();

    expect($user->fresh()->can($permission->name))->toBeFalse();
    $this->assertDatabaseHas('role_has_permissions', ['permission_id' => $permission->id]);
    $permission->restore();
    expect($user->fresh()->can($permission->name))->toBeTrue();
    $permission->delete();
    $permission->forceDelete();
    $this->assertDatabaseMissing('role_has_permissions', ['permission_id' => $permission->id]);
});

test('the last active super admin and the super admin role remain protected from force delete', function () {
    $admin = softDeleteActor(superAdmin: true);
    $role = Role::findByName(User::SUPER_ADMIN);

    expect(Gate::forUser($admin)->allows('forceDelete', $admin))->toBeFalse();
    expect(Gate::forUser($admin)->allows('forceDelete', $role))->toBeFalse();
    expect(fn () => $admin->forceDelete())->toThrow(ValidationException::class);
    expect(fn () => $role->forceDelete())->toThrow(ValidationException::class);
    $this->assertNotSoftDeleted($admin);
    $this->assertNotSoftDeleted($role);
});

test('ordinary recovery permissions do not allow restoring a super admin account', function () {
    softDeleteActor(superAdmin: true);
    $target = softDeleteActor(superAdmin: true);
    $target->delete();
    $actor = softDeleteActor(['panel.access', 'users.viewAny', 'users.restore', 'users.forceDelete']);

    expect(Gate::forUser($actor)->allows('restore', $target))->toBeFalse();
    expect(Gate::forUser($actor)->allows('forceDelete', $target))->toBeFalse();
});

test('seeding restores deleted built in definitions without duplicate identifiers or broader default grants', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $permission = Permission::findByName('users.restore');
    $role = Role::findByName('Viewer');
    $permission->delete();
    $role->delete();

    $this->seed(RolesAndPermissionsSeeder::class);

    $this->assertDatabaseCount('permissions', 79);
    $this->assertDatabaseCount('roles', 3);
    $this->assertNotSoftDeleted($permission);
    $this->assertNotSoftDeleted($role);
    expect(Role::findByName('Admin')->hasPermissionTo('users.restore'))->toBeFalse();
    expect(Role::findByName('Admin')->hasPermissionTo('users.forceDelete'))->toBeFalse();
    expect(Role::findByName('Viewer')->hasPermissionTo('users.restore'))->toBeFalse();
});

test('a deleted user cannot authenticate or keep panel access through a cached user instance', function () {
    $user = softDeleteActor(['panel.access']);
    $user->delete();

    expect(auth()->attempt(['email' => $user->email, 'password' => 'password']))->toBeFalse();
    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
});

test('trashed super admins do not count as active backup administrators', function () {
    $active = softDeleteActor(superAdmin: true);
    $backup = softDeleteActor(superAdmin: true);
    $backup->delete();

    expect($active->isLastSuperAdmin())->toBeTrue();
    expect(fn () => $active->delete())->toThrow(ValidationException::class);

    $this->assertNotSoftDeleted($active);
});

test('revoking force delete permission blocks a previously opened confirmation', function () {
    $actor = softDeleteActor(['panel.access', 'permissions.viewAny', 'permissions.forceDelete']);
    $target = Permission::factory()->create();
    $target->delete();
    $this->actingAs($actor);
    $component = Livewire::test(ManagePermissions::class)->filterTable('trashed', false)
        ->mountAction(TestAction::make('forceDelete')->table($target));
    $actor->revokePermissionTo('permissions.forceDelete');

    $component->call('callMountedAction');

    $this->assertSoftDeleted($target);
});
