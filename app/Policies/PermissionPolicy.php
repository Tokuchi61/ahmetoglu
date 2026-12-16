<?php

namespace App\Policies;

use App\Models\Permission;
use App\Models\User;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('permissions.viewAny');
    }

    public function view(User $user, Permission $record): bool
    {
        return $user->can('permissions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('permissions.create');
    }

    public function update(User $user, Permission $record): bool
    {
        return $user->can('permissions.update');
    }

    public function delete(User $user, Permission $record): bool
    {
        return $user->can('permissions.delete');
    }

    public function restore(User $user, Permission $record): bool
    {
        return $record->trashed() && $user->can('permissions.restore');
    }

    public function forceDelete(User $user, Permission $record): bool
    {
        return $record->trashed() && $user->can('permissions.forceDelete');
    }
}
