<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Filament\Tables\CatalogTableDefaults;
use App\Models\Category;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

final class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return CatalogTableDefaults::configure($table, [
            TextColumn::make('parent.name')->label('Üst kategori')->sortable()->toggleable(),
            TextColumn::make('products_count')->counts('products')->label('Ürün sayısı')->sortable()->toggleable(),
            TextColumn::make('visit_logs_count')->counts('visitLogs')->label('Görüntülenme')->numeric()->sortable()->toggleable()->visible(fn (): bool => Gate::allows('analytics.view')),
        ], [
            SelectFilter::make('parent_id')->label('Üst kategori')->options(fn (): array => Category::parentOptions())->searchable(),
        ]);
    }
}
