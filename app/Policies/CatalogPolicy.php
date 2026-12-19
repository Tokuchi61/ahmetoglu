<?php

namespace App\Policies;

use App\Models\Catalog;
use App\Models\User;

final class CatalogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('catalogs.viewAny');
    }

    public function view(User $user, Catalog $record): bool
    {
        return $user->can('catalogs.view');
    }

    public function create(User $user): bool
    {
        return $user->can('catalogs.create');
    }

    public function update(User $user, Catalog $record): bool
    {
        return $user->can('catalogs.update');
    }

    public function delete(User $user, Catalog $record): bool
    {
        return $user->can('catalogs.delete');
    }
}
