<?php

namespace App\Observers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RoleObserver
{
    public function updating(Role $role): void
    {
        if ($role->getOriginal('name') === User::SUPER_ADMIN
            && $role->getOriginal('guard_name') === 'web'
            && $role->isDirty(['name', 'guard_name'])) {
            throw ValidationException::withMessages(['name' => 'Süper Yönetici rolünün adı ve koruması değiştirilemez.']);
        }
    }

    public function deleting(Role $role): void
    {
        if ($role->name === User::SUPER_ADMIN && $role->guard_name === 'web') {
            throw ValidationException::withMessages(['name' => 'Süper Yönetici rolü silinemez.']);
        }
    }
}
