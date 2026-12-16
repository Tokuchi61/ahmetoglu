<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    use SoftDeletes;

    public function delete(): ?bool
    {
        if ($this->name === User::SUPER_ADMIN && $this->guard_name === 'web') {
            throw ValidationException::withMessages(['name' => 'Süper Yönetici rolü silinemez.']);
        }

        return parent::delete();
    }
}
