<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.viewAny');
    }

    public function view(User $user, Product $record): bool
    {
        return $user->can('products.view');
    }

    public function create(User $user): bool
    {
        return $user->can('products.create');
    }

    public function update(User $user, Product $record): bool
    {
        return ! $record->trashed() && $user->can('products.update');
    }

    public function delete(User $user, Product $record): bool
    {
        return ! $record->trashed() && $user->can('products.delete');
    }

    public function restore(User $user, Product $record): bool
    {
        return $record->trashed() && $user->can('products.restore');
    }

    public function forceDelete(User $user, Product $record): bool
    {
        return $record->trashed() && $user->can('products.forceDelete');
    }
}
