<?php

namespace App\Filament\Resources\Announcements\Tables;

use App\Models\Announcement;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

final class AnnouncementsTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            IconColumn::make('icon')->label('İkon')->icon(fn (Announcement $record): string => $record->displayIcon())->toggleable(),
            TextColumn::make('title')->label('Başlık')->searchable()->sortable()->wrap()->toggleable(),
            TextColumn::make('description')->label('Açıklama')->limit(60)->toggleable(isToggledHiddenByDefault: true),
            IconColumn::make('is_active')->label('Yayında')->boolean()->sortable()->toggleable(),
            TextColumn::make('sort_order')->label('Sıra')->sortable()->toggleable(),
            TextColumn::make('created_at')->label('Oluşturulma tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('Güncellenme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters([
                TernaryFilter::make('is_active')->label('Yayın durumu')->placeholder('Tümü')->trueLabel('Yayında')->falseLabel('Taslak'),
                SelectFilter::make('icon')->label('İkon')->options(Announcement::ICONS),
            ])->recordActions([EditAction::make(), DeleteAction::make()->label('Sil')])
            ->emptyStateHeading('Henüz duyuru eklenmedi')
            ->emptyStateDescription('Yeni duyuru oluşturup ana sayfada yayımlayabilirsiniz.');
    }
}
