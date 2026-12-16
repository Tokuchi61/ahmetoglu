<?php

namespace App\Policies;

use App\Models\AttributeDefinition;
use App\Models\User;

class AttributeDefinitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attribute_definitions.viewAny');
    }

    public function view(User $user, AttributeDefinition $record): bool
    {
        return $user->can('attribute_definitions.view');
    }

    public function create(User $user): bool
    {
        return $user->can('attribute_definitions.create');
    }

    public function update(User $user, AttributeDefinition $record): bool
    {
        return ! $record->trashed() && $user->can('attribute_definitions.update');
    }

    public function delete(User $user, AttributeDefinition $record): bool
    {
        return ! $record->trashed() && $user->can('attribute_definitions.delete');
    }

    public function restore(User $user, AttributeDefinition $record): bool
    {
        return $record->trashed() && $user->can('attribute_definitions.restore');
    }

    public function forceDelete(User $user, AttributeDefinition $record): bool
    {
        return $record->trashed() && $user->can('attribute_definitions.forceDelete');
    }
}
