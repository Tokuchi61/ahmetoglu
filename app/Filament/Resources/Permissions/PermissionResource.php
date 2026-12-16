<?php

namespace App\Filament\Resources\Permissions;

use App\Filament\Resources\Permissions\Pages\ManagePermissions;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Permission;
use UnitEnum;

class PermissionResource extends Resource
{
    protected static ?string $model = Permission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Yetki Yönetimi';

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

        [$resource, $action] = array_pad(explode('.', $name, 2), 2, '');
        $resources = ['users' => 'Kullanıcılar', 'roles' => 'Roller', 'permissions' => 'İzinler'];
        $actions = ['viewAny' => 'Listeleme', 'view' => 'Görüntüleme', 'create' => 'Oluşturma', 'update' => 'Güncelleme', 'delete' => 'Silme'];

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
            TextColumn::make('name')->label('İzin')->formatStateUsing(fn (string $state): string => static::permissionLabel($state))->searchable()->sortable(),
        ])->recordActions([
            ViewAction::make(),
            EditAction::make()->mutateDataUsing(fn (array $data): array => ['name' => $data['name'], 'guard_name' => 'web']),
            DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePermissions::route('/')];
    }
}
