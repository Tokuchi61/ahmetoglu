<?php

namespace App\Policies;

use App\Models\AttributeTemplate;
use App\Models\User;

class AttributeTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attribute_templates.viewAny');
    }

    public function view(User $user, AttributeTemplate $record): bool
    {
        return $user->can('attribute_templates.view');
    }

    public function create(User $user): bool
    {
        return $user->can('attribute_templates.create');
    }

    public function update(User $user, AttributeTemplate $record): bool
    {
        return ! $record->trashed() && $user->can('attribute_templates.update');
    }

    public function delete(User $user, AttributeTemplate $record): bool
    {
        return ! $record->trashed() && $user->can('attribute_templates.delete');
    }

    public function restore(User $user, AttributeTemplate $record): bool
    {
        return $record->trashed() && $user->can('attribute_templates.restore');
    }

    public function forceDelete(User $user, AttributeTemplate $record): bool
    {
        return $record->trashed() && $user->can('attribute_templates.forceDelete');
    }
}
