<?php

namespace App\Filament\Resources\Catalogs\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

final class CatalogsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('name')->label('Katalog adı')->searchable()->sortable(),
            IconColumn::make('is_active')->label('Yayında')->boolean()->sortable(),
            TextColumn::make('sort_order')->label('Sıra')->sortable(),
        ])->columnManager()->filters([TernaryFilter::make('is_active')->label('Yayın durumu')])->recordActions([EditAction::make(), DeleteAction::make()->label('Sil')]);
    }
}
