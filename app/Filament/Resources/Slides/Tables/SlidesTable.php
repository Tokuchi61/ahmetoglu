<?php

namespace App\Filament\Resources\Slides\Tables;

use App\Models\Slide;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

final class SlidesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            TextColumn::make('id')->label('Kayıt no')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('title')->label('Başlık')->placeholder('Site sloganı')->searchable()->sortable()->toggleable(),
            TextColumn::make('sort_order')->label('Sıra')->sortable()->toggleable(),
            IconColumn::make('is_active')->label('Yayında')->boolean()->sortable()->toggleable(),
            TextColumn::make('created_at')->label('Oluşturulma tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('Güncellenme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(),
            TextColumn::make('deleted_at')->label('Silinme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters([
                TernaryFilter::make('is_active')->label('Yayın durumu')->placeholder('Tümü')->trueLabel('Yayında')->falseLabel('Pasif'),
                TrashedFilter::make()->label('Çöp kutusu')->placeholder('Silinmemiş kayıtlar')->trueLabel('Tüm kayıtlar')->falseLabel('Yalnızca silinen kayıtlar'),
            ])->recordActions([
                Action::make('view')->label('Görüntüle')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Slide $record): string => route('home').'#slayt-'.$record->id)->openUrlInNewTab()
                    ->visible(fn (Slide $record): bool => $record->is_active && ! $record->trashed() && Gate::allows('view', $record)),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make()->label('Geri yükle')->authorize(fn (Slide $record): bool => Gate::allows('restore', $record)),
                ForceDeleteAction::make()->label('Kalıcı sil')->authorize(fn (Slide $record): bool => Gate::allows('forceDelete', $record)),
            ]);
    }
}
