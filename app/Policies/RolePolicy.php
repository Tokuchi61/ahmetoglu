<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.viewAny');
    }

    public function view(User $user, Role $record): bool
    {
        return $user->can('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create');
    }

    public function update(User $user, Role $record): bool
    {
        return ! ($record->name === User::SUPER_ADMIN && $record->guard_name === 'web') && $user->can('roles.update');
    }

    public function delete(User $user, Role $record): bool
    {
        return ! ($record->name === User::SUPER_ADMIN && $record->guard_name === 'web') && $user->can('roles.delete');
    }

    public function restore(User $user, Role $record): bool
    {
        return $record->trashed() && ! ($record->name === User::SUPER_ADMIN && $record->guard_name === 'web') && $user->can('roles.restore');
    }

    public function forceDelete(User $user, Role $record): bool
    {
        return $record->trashed() && ! ($record->name === User::SUPER_ADMIN && $record->guard_name === 'web') && $user->can('roles.forceDelete');
    }
}
