<?php

namespace App\Providers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Observers\RoleObserver;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Permission::class, PermissionPolicy::class);
        Role::observe(RoleObserver::class);

        Gate::before(function (User $user, string $ability, array $arguments): ?bool {
            $record = $arguments[0] ?? null;

            if ($record instanceof Role && $record->name === User::SUPER_ADMIN && $record->guard_name === 'web' && in_array($ability, ['delete', 'forceDelete'], true)) {
                return false;
            }

            if ($record instanceof User && in_array($ability, ['delete', 'forceDelete'], true) && $record->isLastSuperAdmin()) {
                return false;
            }

            if ($user->hasRole(User::SUPER_ADMIN, 'web')) {
                return true;
            }

            if (in_array($ability, ['users.assignRoles', 'roles.assignPermissions'], true)) {
                return false;
            }

            return null;
        });

        app(PermissionRegistrar::class)->registerPermissions(Gate::getFacadeRoot());
    }
}
