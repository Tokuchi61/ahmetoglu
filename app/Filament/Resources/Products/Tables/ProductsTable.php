<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Tables\CatalogTableDefaults;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

final class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return CatalogTableDefaults::configure($table, [
            TextColumn::make('product_code')->label('Ürün kodu')->searchable()->sortable()->toggleable(),
            TextColumn::make('categories.name')->label('Kategoriler')->badge()->toggleable(),
            IconColumn::make('is_featured')->label('Öne çıkan')->boolean()->sortable()->toggleable(),
        ], [
            SelectFilter::make('categories')->label('Kategori')->relationship('categories', 'name')->searchable()->preload(),
            TernaryFilter::make('is_featured')->label('Öne çıkan')->placeholder('Tümü')->trueLabel('Evet')->falseLabel('Hayır'),
        ]);
    }
}
