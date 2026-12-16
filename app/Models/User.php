<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use HasRoles {
        syncRoles as private syncAssignedRoles;
        removeRole as private removeAssignedRole;
    }
    use SoftDeletes;

    public const SUPER_ADMIN = 'Super Admin';

    public function canAccessPanel(Panel $panel): bool
    {
        return ! $this->trashed() && $panel->getId() === 'admin' && $this->can('panel.access');
    }

    public function isLastSuperAdmin(): bool
    {
        $role = Role::query()->where('name', self::SUPER_ADMIN)->where('guard_name', 'web')->first();
        $superAdmins = $role?->users()->lockForUpdate()->get();

        return $superAdmins?->count() === 1 && $superAdmins->first()->is($this);
    }

    public function syncRoles(mixed ...$roles): static
    {
        $roleIds = $this->collectRoles($roles);

        return DB::transaction(function () use ($roles, $roleIds): static {
            $superAdmin = Role::query()->where('name', self::SUPER_ADMIN)->where('guard_name', 'web')->lockForUpdate()->first();

            if ($superAdmin && ! in_array($superAdmin->getKey(), $roleIds) && $this->isLastSuperAdmin()) {
                throw ValidationException::withMessages(['roles' => 'Son Süper Yönetici rolü kaldırılamaz.']);
            }

            return $this->syncAssignedRoles(...$roles);
        });
    }

    public function removeRole(mixed ...$role): static
    {
        $roleIds = $this->collectRoles($role);

        return DB::transaction(function () use ($role, $roleIds): static {
            $superAdmin = Role::query()->where('name', self::SUPER_ADMIN)->where('guard_name', 'web')->lockForUpdate()->first();

            if ($superAdmin && in_array($superAdmin->getKey(), $roleIds) && $this->isLastSuperAdmin()) {
                throw ValidationException::withMessages(['roles' => 'Son Süper Yönetici rolü kaldırılamaz.']);
            }

            return $this->removeAssignedRole(...$role);
        });
    }

    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            Role::query()->where('name', self::SUPER_ADMIN)->where('guard_name', 'web')->lockForUpdate()->first();

            if ($this->isLastSuperAdmin()) {
                throw ValidationException::withMessages(['roles' => 'Son Süper Yönetici silinemez.']);
            }

            return parent::delete();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
