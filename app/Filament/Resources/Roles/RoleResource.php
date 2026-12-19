<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Permissions\PermissionResource;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Kullanıcı Yönetimi';

    protected static ?string $modelLabel = 'Rol';

    protected static ?string $pluralModelLabel = 'Roller';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('guard_name', 'web');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Section::make('Rol bilgileri')->columnSpan(1)
                    ->description('Rolü tanımlayın, ardından bu role verilecek izinleri seçin.')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->schema([
                        TextInput::make('name')->label('Rol adı')->validationAttribute('rol adı')
                            ->required()->maxLength(255)->autocomplete('off')
                            ->disabled(fn (?Role $record): bool => $record?->name === User::SUPER_ADMIN)
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web'))
                            ->rules([Rule::notIn([User::SUPER_ADMIN])]),
                    ]),
                Section::make('Rol izinleri')->columnSpan(['default' => 1, 'lg' => 2])
                    ->description('İzinler işlem alanına göre gruplandırılmıştır. Her kategoriyi ayrı ayrı seçebilir veya temizleyebilirsiniz.')
                    ->icon(Heroicon::OutlinedKey)
                    ->visible(fn (): bool => Gate::allows('roles.assignPermissions'))
                    ->columns(['default' => 1, 'xl' => 2])
                    ->schema(fn (): array => static::permissionSections()),
            ]),
        ]);
    }

    /** @return array<Section> */
    public static function permissionSections(): array
    {
        $labels = [
            'panel' => 'Yönetim paneli', 'users' => 'Kullanıcı yönetimi',
            'roles' => 'Rol yönetimi', 'permissions' => 'İzin yönetimi',
            'catalogs' => 'Kataloglar', 'references' => 'Referanslar', 'products' => 'Ürünler', 'categories' => 'Kategoriler', 'pages' => 'Sayfa yönetimi', 'slides' => 'Ana sayfa slaytları',
            'settings_general' => 'Genel Ayarlar', 'settings_branding' => 'Kurumsal Kimlik',
            'settings_contact' => 'İletişim Ayarları', 'settings_social_media' => 'Sosyal Medya',
            'settings_product' => 'Ürün Ayarları', 'settings_seo' => 'SEO Ayarları',
        ];

        return Permission::query()->where('guard_name', 'web')->orderBy('name')->get()
            ->groupBy(fn (Permission $permission): string => static::permissionCategory($permission->name))
            ->map(fn (Collection $permissions, string $category): Section => Section::make($labels[$category] ?? 'Diğer izinler: '.$category)
                ->description($permissions->count().' izin')
                ->compact()
                ->schema([
                    CheckboxList::make('permission_groups.'.$category)->label('İzin seçimi')
                        ->options($permissions->mapWithKeys(fn (Permission $permission): array => [$permission->id => PermissionResource::permissionLabel($permission->name)])->all())
                        ->columns(['default' => 1, 'md' => 2])->bulkToggleable()
                        ->selectAllAction(fn (Action $action): Action => $action->label('Tümünü seç'))
                        ->deselectAllAction(fn (Action $action): Action => $action->label('Seçimi temizle'))
                        ->nestedRecursiveRules([Rule::in($permissions->modelKeys())]),
                ]))->values()->all();
    }

    public static function permissionCategory(string $name): string
    {
        $parts = explode('.', $name);

        return $parts[0] === 'settings' ? 'settings_'.($parts[1] ?? 'other') : $parts[0];
    }

    /** @param array<string, mixed> $data */
    public static function saveRole(array $data, ?Role $record = null): Role
    {
        Gate::authorize($record ? 'update' : 'create', $record ?? Role::class);

        if (array_key_exists('permission_groups', $data)) {
            Gate::authorize('roles.assignPermissions');
            $data['permissions'] = collect($data['permission_groups'])->flatten()->unique()->values()->all();
        }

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
            TextColumn::make('id')->label('Kayıt no')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('name')->label('Rol adı')->searchable()->sortable()->toggleable(),
            TextColumn::make('permissions_count')->label('İzin sayısı')->counts('permissions')->sortable()->toggleable(),
            TextColumn::make('users_count')->label('Kullanıcı sayısı')->counts('users')->sortable()->toggleable(),
            TextColumn::make('created_at')->label('Oluşturulma tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('Güncellenme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('deleted_at')->label('Silinme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])
            ->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters([
                TrashedFilter::make()->label('Çöp kutusu')->placeholder('Silinmemiş kayıtlar')->trueLabel('Tüm kayıtlar')->falseLabel('Yalnızca silinen kayıtlar'),
                SelectFilter::make('permissions')->label('İzinler')->multiple()->searchable()->preload()
                    ->relationship('permissions', 'name', modifyQueryUsing: fn (Builder $query): Builder => $query->where('guard_name', 'web'))
                    ->getOptionLabelFromRecordUsing(fn (Permission $record): string => PermissionResource::permissionLabel($record->name)),
                TernaryFilter::make('has_users')->label('Kullanıcı ataması')->placeholder('Tümü')
                    ->trueLabel('Kullanıcısı olan roller')->falseLabel('Kullanıcısı olmayan roller')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('users'),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('users'),
                    ),
            ])->recordActions([
                ViewAction::make(),
                EditAction::make()->url(fn (Role $record): string => static::getUrl('edit', ['record' => $record])),
                DeleteAction::make(),
                RestoreAction::make()->label('Geri yükle')->authorize(fn (Role $record): bool => Gate::allows('restore', $record)),
                ForceDeleteAction::make()->label('Kalıcı sil')->authorize(fn (Role $record): bool => Gate::allows('forceDelete', $record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
