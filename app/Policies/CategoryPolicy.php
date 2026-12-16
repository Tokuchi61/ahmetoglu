<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('categories.viewAny');
    }

    public function view(User $user, Category $record): bool
    {
        return $user->can('categories.view');
    }

    public function create(User $user): bool
    {
        return $user->can('categories.create');
    }

    public function update(User $user, Category $record): bool
    {
        return ! $record->trashed() && $user->can('categories.update');
    }

    public function delete(User $user, Category $record): bool
    {
        return ! $record->trashed() && $user->can('categories.delete');
    }

    public function restore(User $user, Category $record): bool
    {
        return $record->trashed() && $user->can('categories.restore');
    }

    public function forceDelete(User $user, Category $record): bool
    {
        return $record->trashed() && $user->can('categories.forceDelete');
    }
}
