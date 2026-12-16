<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Models\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Permission;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Yetki Yönetimi';

    protected static ?string $modelLabel = 'Rol';

    protected static ?string $pluralModelLabel = 'Roller';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('guard_name', 'web');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Rol adı')->required()->maxLength(255)
                ->disabled(fn (?Role $record): bool => $record?->name === User::SUPER_ADMIN)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web'))
                ->rules([Rule::notIn([User::SUPER_ADMIN])]),
            Select::make('permissions')->label('İzinler')->multiple()->searchable()
                ->options(fn (): array => Permission::query()->where('guard_name', 'web')->get()->mapWithKeys(fn (Permission $permission): array => [$permission->id => PermissionResource::permissionLabel($permission->name)])->all())
                ->visible(fn (): bool => Gate::allows('roles.assignPermissions')),
        ]);
    }

    /** @param array<string, mixed> $data */
    public static function saveRole(array $data, ?Role $record = null): Role
    {
        Gate::authorize($record ? 'update' : 'create', $record ?? Role::class);

        return DB::transaction(function () use ($data, $record): Role {
            if (array_key_exists('permissions', $data)) {
                Gate::authorize('roles.assignPermissions');
            }

            $role = $record ?? new Role(['guard_name' => 'web']);
            $role->fill(collect($data)->only('name')->all());
            $role->save();

            if (array_key_exists('permissions', $data)) {
                $role->syncPermissions(Permission::query()->where('guard_name', 'web')->whereKey($data['permissions'])->get());
            }

            return $role;
        });
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Rol adı')->searchable()->sortable(),
            TextColumn::make('permissions_count')->label('İzin sayısı')->counts('permissions'),
        ])->recordActions([
            ViewAction::make(),
            EditAction::make()
                ->mutateRecordDataUsing(fn (array $data, Role $record): array => [...$data, 'permissions' => $record->permissions()->pluck('permissions.id')->all()])
                ->using(fn (Role $record, array $data): Role => static::saveRole($data, $record)),
            DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageRoles::route('/')];
    }
}
