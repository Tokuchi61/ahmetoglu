<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.viewAny');
    }

    public function view(User $user, User $record): bool
    {
        return $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $record): bool
    {
        return ! $record->hasRole(User::SUPER_ADMIN, 'web') && $user->can('users.update');
    }

    public function delete(User $user, User $record): bool
    {
        return ! $record->hasRole(User::SUPER_ADMIN, 'web') && $user->can('users.delete');
    }

    public function restore(User $user, User $record): bool
    {
        return $record->trashed() && ! $record->hasRole(User::SUPER_ADMIN, 'web') && $user->can('users.restore');
    }

    public function forceDelete(User $user, User $record): bool
    {
        return $record->trashed() && ! $record->hasRole(User::SUPER_ADMIN, 'web') && $user->can('users.forceDelete');
    }
}
