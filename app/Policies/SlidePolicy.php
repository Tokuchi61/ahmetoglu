<?php

namespace App\Policies;

use App\Models\Slide;
use App\Models\User;

class SlidePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('slides.viewAny');
    }

    public function view(User $user, Slide $record): bool
    {
        return $user->can('slides.view');
    }

    public function create(User $user): bool
    {
        return $user->can('slides.create');
    }

    public function update(User $user, Slide $record): bool
    {
        return $user->can('slides.update');
    }

    public function delete(User $user, Slide $record): bool
    {
        return ! $record->trashed() && $user->can('slides.delete');
    }

    public function restore(User $user, Slide $record): bool
    {
        return $record->trashed() && $user->can('slides.restore');
    }

    public function forceDelete(User $user, Slide $record): bool
    {
        return $record->trashed() && $user->can('slides.forceDelete');
    }
}
