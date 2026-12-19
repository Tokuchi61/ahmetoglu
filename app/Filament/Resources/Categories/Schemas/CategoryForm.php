<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Schemas\CatalogFields;
use App\Filament\Schemas\Seo\SeoFields;
use App\Models\Category;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

final class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make('Kategori')->tabs([
                Tab::make('Genel bilgiler')->schema([
                    Grid::make(['default' => 1, 'lg' => 3])->schema([
                        Section::make('Genel bilgiler')->columnSpan(['default' => 1, 'lg' => 2])->columns(['default' => 1, 'sm' => 2])->schema([
                            TextInput::make('name')->live(onBlur: true)->label('Ad')->required()->maxLength(255),
                            CatalogFields::slug()->live(onBlur: true),
                            Select::make('parent_id')->label('Üst kategori')->searchable()
                                ->options(fn (?Category $record): array => Category::parentOptions($record?->id))->columnSpanFull(),
                            Textarea::make('description')->live(onBlur: true)->label('Açıklama')->maxLength(5000)->columnSpanFull(),
                            CatalogFields::image('cover', 'Kategori görseli', 'category_images')->live(),
                        ]),
                        Section::make('Yayın ve sıralama')->columnSpan(1)->schema([
                            Toggle::make('is_active')->label('Aktif')->default(false),
                            CatalogFields::sortOrder(),
                        ]),
                    ]),
                ]),
                Tab::make('SEO ve Paylaşım')->schema(SeoFields::components('category')),
            ]),
        ]);
    }
}
