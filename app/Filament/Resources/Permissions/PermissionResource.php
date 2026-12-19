<?php

namespace App\Filament\Resources\Permissions;

use App\Filament\Resources\Permissions\Pages\ManagePermissions;
use App\Models\Permission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class PermissionResource extends Resource
{
    protected static ?string $model = Permission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Kullanıcı Yönetimi';

    protected static ?string $modelLabel = 'İzin';

    protected static ?string $pluralModelLabel = 'İzinler';

    protected static ?string $recordTitleAttribute = 'name';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('guard_name', 'web');
    }

    public static function permissionLabel(string $name): string
    {
        if ($name === 'panel.access') {
            return 'Yönetim paneline erişim';
        }

        if (str_starts_with($name, 'settings.')) {
            [, $group, $action] = array_pad(explode('.', $name, 3), 3, '');
            $groups = ['general' => 'Genel Ayarlar', 'branding' => 'Kurumsal Kimlik', 'contact' => 'İletişim Ayarları', 'social_media' => 'Sosyal Medya', 'product' => 'Ürün Ayarları', 'seo' => 'SEO Ayarları'];
            $actions = ['view' => 'Görüntüleme', 'update' => 'Güncelleme'];

            return isset($groups[$group], $actions[$action]) ? "{$groups[$group]}: {$actions[$action]}" : $name;
        }

        [$resource, $action] = array_pad(explode('.', $name, 2), 2, '');
        $resources = ['users' => 'Kullanıcılar', 'roles' => 'Roller', 'permissions' => 'İzinler', 'catalogs' => 'Kataloglar', 'references' => 'Referanslar', 'products' => 'Ürünler', 'categories' => 'Kategoriler', 'pages' => 'Sayfalar', 'slides' => 'Ana sayfa slaytları'];
        $actions = ['bulkUpdate' => 'Toplu güncelleme', 'viewAny' => 'Listeleme', 'view' => 'Görüntüleme', 'create' => 'Oluşturma', 'update' => 'Güncelleme', 'delete' => 'Silme', 'restore' => 'Geri yükleme', 'forceDelete' => 'Kalıcı silme'];

        return isset($resources[$resource], $actions[$action]) ? "{$resources[$resource]}: {$actions[$action]}" : $name;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('İzin tanımlayıcısı')->validationAttribute('izin tanımlayıcısı')->required()->maxLength(255)
                ->helperText('İngilizce kaynak ve işlem adı kullanın. Örnek: users.update')
                ->regex('/^[a-z][a-zA-Z0-9]*(\.[a-zA-Z][a-zA-Z0-9]*)+$/')
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->label('Kayıt no')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('name')->label('İzin')->formatStateUsing(fn (string $state): string => static::permissionLabel($state))->searchable()->sortable()->toggleable(),
            TextColumn::make('identifier')->label('İzin tanımlayıcısı')->state(fn (Permission $record): string => $record->name)
                ->sortable(['name'])->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('roles_count')->label('Rol sayısı')->counts('roles')->sortable()->toggleable(),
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
                SelectFilter::make('resource')->label('İzin grubu')->options([
                    'users' => 'Kullanıcılar', 'roles' => 'Roller', 'permissions' => 'İzinler', 'catalogs' => 'Kataloglar', 'references' => 'Referanslar', 'products' => 'Ürünler', 'categories' => 'Kategoriler', 'pages' => 'Sayfalar', 'slides' => 'Ana sayfa slaytları', 'settings' => 'Site ayarları', 'panel' => 'Yönetim paneli',
                ])->query(fn (Builder $query, array $data): Builder => $query->when(
                    filled($data['value'] ?? null), fn (Builder $query): Builder => $query->where('name', 'like', $data['value'].'.%'),
                )),
                TernaryFilter::make('has_roles')->label('Rol ataması')->placeholder('Tümü')
                    ->trueLabel('Role atanmış izinler')->falseLabel('Role atanmamış izinler')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('roles'),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('roles'),
                    ),
            ])->recordActions([
                ViewAction::make(),
                EditAction::make()->mutateDataUsing(fn (array $data): array => ['name' => $data['name'], 'guard_name' => 'web']),
                DeleteAction::make(),
                RestoreAction::make()->label('Geri yükle')->authorize(fn (Permission $record): bool => Gate::allows('restore', $record)),
                ForceDeleteAction::make()->label('Kalıcı sil')->authorize(fn (Permission $record): bool => Gate::allows('forceDelete', $record)),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePermissions::route('/')];
    }
}
