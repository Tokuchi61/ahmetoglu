<?php

namespace App\Filament\Schemas\Settings;

use App\Services\ProductListingService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

final class ProductSettingsSchema
{
    /** @return list<Component> */
    public static function components(): array
    {
        return [
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('Katalog düzeni')->columns(['default' => 1, 'sm' => 2])->schema([
                    Select::make('per_page')->label('Sayfa başına ürün')->options(array_combine(ProductListingService::SIZES, ProductListingService::SIZES))->required(),
                    Select::make('default_sort')->label('Varsayılan sıralama')->options(ProductListingService::SORTS)->required(),
                    TextInput::make('featured_limit')->label('Ana sayfadaki ürün sayısı')->integer()->minValue(1)->maxValue(24)->required(),
                    TextInput::make('related_limit')->label('Benzer ürün sayısı')->integer()->minValue(1)->maxValue(24)->required(),
                    Toggle::make('search_enabled')->label('Ürün araması'),
                    Toggle::make('show_empty_categories')->label('Boş kategorileri göster')->helperText('Alt dallarında görünür ürün olan kategoriler korunur.'),
                ]),
                Section::make('Ürün görünümü')->columns(['default' => 1, 'sm' => 2])->schema([
                    Toggle::make('show_code')->label('Ürün kodunu göster'),
                    Toggle::make('show_attributes')->label('Teknik özellikleri göster'),
                    Toggle::make('show_quote')->label('Teklif al butonunu göster'),
                    Toggle::make('show_related')->label('Benzer ürünleri göster'),
                    Toggle::make('show_share')->label('Paylaşım bağlantılarını göster'),
                ]),
            ]),
        ];
    }
}
