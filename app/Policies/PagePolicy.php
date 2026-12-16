<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pages.viewAny');
    }

    public function view(User $user, Page $record): bool
    {
        return $user->can('pages.view');
    }

    public function create(User $user): bool
    {
        return $user->can('pages.create');
    }

    public function update(User $user, Page $record): bool
    {
        return $user->can('pages.update');
    }

    public function delete(User $user, Page $record): bool
    {
        return $user->can('pages.delete');
    }

    public function restore(User $user, Page $record): bool
    {
        return $record->trashed() && $user->can('pages.restore');
    }

    public function forceDelete(User $user, Page $record): bool
    {
        return $record->trashed() && $user->can('pages.forceDelete');
    }
}
