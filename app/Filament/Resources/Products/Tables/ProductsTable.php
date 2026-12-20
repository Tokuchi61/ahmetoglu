<?php

namespace App\Filament\Resources\Products\Tables;

use App\Actions\CopyProduct;
use App\Filament\Resources\Products\ProductBulkActions;
use App\Filament\Tables\CatalogTableDefaults;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

final class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return CatalogTableDefaults::configure($table, [
            TextColumn::make('product_code')->label('Ürün kodu')->searchable()->sortable()->toggleable(),
            TextColumn::make('visit_logs_count')->counts('visitLogs')->label('Görüntülenme')->numeric()->sortable()->toggleable()->visible(fn (): bool => Gate::allows('analytics.view')),
            TextColumn::make('category.name')->label('Kategori')->badge()->sortable()->toggleable(),
            IconColumn::make('is_featured')->label('Öne çıkan')->boolean()->sortable()->toggleable(),
        ], [
            SelectFilter::make('category')->label('Kategori')->relationship('category', 'name')->searchable(),
            TernaryFilter::make('is_featured')->label('Öne çıkan')->placeholder('Tümü')->trueLabel('Evet')->falseLabel('Hayır'),
        ], [Action::make('copy')->label('Kopyala')->requiresConfirmation()->modalDescription('Ürün, belgeleri ve görselleriyle birlikte pasif olarak kopyalanır.')->visible(fn (Product $record): bool => ! $record->trashed() && Gate::allows('view', $record) && Gate::allows('create', Product::class))->action(function (Product $record, CopyProduct $copy): void {
            $new = $copy->handle($record);
            Notification::make()->title('Ürün kopyalandı')->body($new->name)->success()->send();
        })])->maxSelectableRecords(100)->toolbarActions([ProductBulkActions::group()]);
    }
}
