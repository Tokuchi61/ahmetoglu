<?php

namespace App\Filament\Resources\References\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

final class ReferencesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('name')->label('Firma adı')->searchable()->sortable(),
            IconColumn::make('show_on_home')->label('Ana sayfada')->boolean()->sortable(),
            IconColumn::make('is_active')->label('Yayında')->boolean()->sortable(),
            TextColumn::make('sort_order')->label('Sıra')->sortable(),
        ])->columnManager()->filters([TernaryFilter::make('is_active')->label('Yayın durumu')])->recordActions([EditAction::make(), DeleteAction::make()->label('Sil')]);
    }
}
