<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Schemas\CatalogFields;
use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Genel bilgiler')->columns(2)->schema([
                TextInput::make('name')->label('Ad')->required()->maxLength(255),
                CatalogFields::slug(),
                Select::make('parent_id')->label('Üst kategori')->searchable()
                    ->options(fn (?Category $record): array => Category::parentOptions($record?->id))->columnSpanFull(),
                Toggle::make('is_active')->label('Aktif')->default(false),
                CatalogFields::sortOrder(),
                Textarea::make('description')->label('Açıklama')->maxLength(5000)->columnSpanFull(),
                CatalogFields::image('cover', 'Kategori görseli', 'category_images'),
            ]),
        ]);
    }
}
