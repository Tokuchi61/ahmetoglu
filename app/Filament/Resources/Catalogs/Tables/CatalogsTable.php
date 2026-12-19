<?php

namespace App\Filament\Resources\Catalogs\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

final class CatalogsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('name')->label('Katalog adı')->searchable()->sortable()->toggleable(),
            IconColumn::make('is_active')->label('Yayında')->boolean()->sortable()->toggleable(),
            TextColumn::make('sort_order')->label('Sıra')->sortable()->toggleable(),
            TextColumn::make('created_at')->label('Oluşturulma tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('Güncellenme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters([SelectFilter::make('source')->label('PDF kaynağı')->options(['upload' => 'Yüklenen PDF', 'folder' => 'Klasör', 'url' => 'Dış bağlantı']), TernaryFilter::make('is_active')->label('Yayın durumu')->placeholder('Tümü')->trueLabel('Yayında')->falseLabel('Pasif')])->recordActions([EditAction::make(), DeleteAction::make()->label('Sil')]);
    }
}
