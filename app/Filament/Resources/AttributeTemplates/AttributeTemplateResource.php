<?php

namespace App\Filament\Resources\AttributeTemplates;

use App\Filament\Resources\AttributeTemplates\Pages\CreateAttributeTemplate;
use App\Filament\Resources\AttributeTemplates\Pages\EditAttributeTemplate;
use App\Filament\Resources\AttributeTemplates\Pages\ListAttributeTemplates;
use App\Filament\Schemas\CatalogSchemas;
use App\Filament\Tables\CatalogTables;
use App\Models\AttributeTemplate;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AttributeTemplateResource extends Resource
{
    protected static ?string $model = AttributeTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|\UnitEnum|null $navigationGroup = 'Ürün Yönetimi';

    protected static ?string $modelLabel = 'Özellik şablonu';

    protected static ?string $pluralModelLabel = 'Özellik şablonları';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CatalogSchemas::form($schema, static::$model);
    }

    public static function table(Table $table): Table
    {
        return CatalogTables::configure($table, static::$model);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttributeTemplates::route('/'),
            'create' => CreateAttributeTemplate::route('/create'),
            'edit' => EditAttributeTemplate::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
