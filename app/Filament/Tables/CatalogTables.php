<?php

namespace App\Filament\Tables;

use App\Models\Category;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class CatalogTables
{
    public static function configure(Table $table, string $model): Table
    {
        $columns = [
            TextColumn::make('id')->label('Kayıt no')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('name')->label('Ad')->searchable()->sortable()->toggleable(),
            IconColumn::make('is_active')->label('Aktif')->boolean()->sortable()->toggleable(),
            TextColumn::make('sort_order')->label('Sıra')->sortable()->toggleable()];
        $filters = [TernaryFilter::make('is_active')->label('Durum')->placeholder('Tümü')->trueLabel('Aktif')->falseLabel('Pasif'),
            TrashedFilter::make()->label('Çöp kutusu')->placeholder('Silinmemiş kayıtlar')->trueLabel('Tüm kayıtlar')->falseLabel('Yalnızca silinen kayıtlar')];
        if (in_array($model, [Product::class, Category::class], true)) {
            $columns[] = TextColumn::make('slug')->label('Kalıcı bağlantı')->sortable()->searchable()->toggleable(isToggledHiddenByDefault: true);
        }
        if ($model === Product::class) {
            $columns[] = TextColumn::make('product_code')->label('Ürün kodu')->searchable()->sortable()->toggleable();
            $columns[] = TextColumn::make('categories.name')->label('Kategoriler')->badge()->toggleable();
            $columns[] = IconColumn::make('is_featured')->label('Öne çıkan')->boolean()->sortable()->toggleable();
            $filters[] = SelectFilter::make('categories')->label('Kategori')->relationship('categories', 'name')->searchable()->preload();
            $filters[] = TernaryFilter::make('is_featured')->label('Öne çıkan')->placeholder('Tümü')->trueLabel('Evet')->falseLabel('Hayır');
        }
        if ($model === Category::class) {
            $columns[] = TextColumn::make('parent.name')->label('Üst kategori')->sortable()->toggleable();
            $columns[] = TextColumn::make('products_count')->counts('products')->label('Ürün sayısı')->sortable()->toggleable();
            $filters[] = SelectFilter::make('parent_id')->label('Üst kategori')->options(fn (): array => Category::parentOptions())->searchable();
        }
        foreach (['created_at' => 'Oluşturulma', 'updated_at' => 'Güncellenme', 'deleted_at' => 'Silinme'] as $key => $label) {
            $columns[] = TextColumn::make($key)->label($label)->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true);
        }

        return $table->defaultSort('sort_order')->columns($columns)->columnManager()->reorderableColumns()->persistColumnsInSession()->persistFiltersInSession()
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->button()->label('Sütunlar'))
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filtreler'))
            ->filtersResetAction(fn (Action $action): Action => $action->label('Filtreleri sıfırla'))
            ->filters($filters)->recordActions([ViewAction::make(), EditAction::make(), DeleteAction::make(), RestoreAction::make()->label('Geri yükle'), ForceDeleteAction::make()->label('Kalıcı sil')]);
    }
}
