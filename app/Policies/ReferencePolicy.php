<?php

namespace App\Policies;

use App\Models\Reference;
use App\Models\User;

final class ReferencePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('references.viewAny');
    }

    public function view(User $user, Reference $record): bool
    {
        return $user->can('references.view');
    }

    public function create(User $user): bool
    {
        return $user->can('references.create');
    }

    public function update(User $user, Reference $record): bool
    {
        return $user->can('references.update');
    }

    public function delete(User $user, Reference $record): bool
    {
        return $user->can('references.delete');
    }
}
