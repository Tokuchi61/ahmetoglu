<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Models\Page;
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

final class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table->defaultSort('title')->columns([
            TextColumn::make('id')->label('Kayıt no')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('title')->label('Başlık')->searchable()->sortable()->toggleable(),
            TextColumn::make('visit_logs_count')->counts('visitLogs')->label('Görüntülenme')->numeric()->sortable()->toggleable()->visible(fn (): bool => Gate::allows('analytics.view')),
            TextColumn::make('slug')->label('Kalıcı bağlantı')->searchable()->sortable()->toggleable(),
            IconColumn::make('is_active')->label('Yayında')->boolean()->sortable()->toggleable(),
            IconColumn::make('show_in_menu')->label('Menüde')->boolean()->sortable()->toggleable(),
            IconColumn::make('show_in_footer')->label('Footer’da')->boolean()->sortable()->toggleable(),
            TextColumn::make('created_at')->label('Oluşturulma tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('Güncellenme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(),
            TextColumn::make('deleted_at')->label('Silinme tarihi')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters([
                TernaryFilter::make('is_active')->label('Yayın durumu')->placeholder('Tümü')->trueLabel('Yayında')->falseLabel('Pasif'),
                TernaryFilter::make('show_in_menu')->label('Menü görünürlüğü')->placeholder('Tümü')->trueLabel('Menüde gösterilenler')->falseLabel('Menüde gizlenenler'),
                TernaryFilter::make('show_in_footer')->label('Footer görünürlüğü')->placeholder('Tümü')->trueLabel('Footer’da gösterilenler')->falseLabel('Footer’da gizlenenler'),
                TrashedFilter::make()->label('Çöp kutusu')->placeholder('Silinmemiş kayıtlar')->trueLabel('Tüm kayıtlar')->falseLabel('Yalnızca silinen kayıtlar'),
            ])->recordActions([
                Action::make('view')->label('Görüntüle')->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Page $record): string => route('page.show', $record->slug))->openUrlInNewTab()
                    ->visible(fn (Page $record): bool => $record->is_active && ! $record->trashed() && Gate::allows('view', $record)),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make()->label('Geri yükle')->authorize(fn (Page $record): bool => Gate::allows('restore', $record)),
                ForceDeleteAction::make()->label('Kalıcı sil')->authorize(fn (Page $record): bool => Gate::allows('forceDelete', $record)),
            ]);
    }
}
