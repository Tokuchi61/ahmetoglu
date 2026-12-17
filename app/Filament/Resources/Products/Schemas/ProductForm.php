<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Schemas\CatalogFields;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        $name = TextInput::make('name')->label('Ad')->required()->maxLength(255);
        $name->live(onBlur: true)->afterStateUpdated(function (?string $state, ?string $old, Get $get, Set $set, string $operation): void {
            if ($operation !== 'create' || (filled($get('slug')) && $get('slug') !== Product::suggestSlug($old))) {
                return;
            }

            $set('slug', Product::suggestSlug($state));
        });

        $fields = [
            $name,
            CatalogFields::slug(),
            TextInput::make('product_code')->label('Ürün kodu')->nullable()->maxLength(100)->unique(ignoreRecord: true),
            Select::make('categories')->label('Kategoriler')->multiple()->relationship('categories', 'name')
                ->options(fn (): array => Category::parentOptions())->searchable()->preload()->required(),
            Select::make('relatedProducts')->label('İlgili ürünler')->multiple()->relationship('relatedProducts', 'name', ignoreRecord: true)->searchable()->preload()->columnSpanFull(),
            Toggle::make('is_featured')->label('Öne çıkar')->default(false),
            Toggle::make('is_active')->label('Aktif')->default(true),
            CatalogFields::sortOrder(),
        ];
        $general = Section::make('Genel bilgiler')->columns(2)->schema($fields);

        return $schema->columns(1)->components([
            Tabs::make('Ürün')->tabs([
                Tab::make('Ürün bilgileri')
                    ->schema([
                        $general,
                        Textarea::make('short_description')->label('Kısa açıklama')->maxLength(1000)
                            ->helperText('Boş bırakırsanız detaylı açıklamadan otomatik bir özet gösterilir.'),
                        RichEditor::make('description')->label('Detaylı açıklama')->fileAttachments(false)->maxLength(100000)->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3', 'bulletList', 'orderedList'], ['undo', 'redo']]),
                    ]),
                Tab::make('Özellikler')
                    ->schema([
                        Repeater::make('specifications')->label('Ürün özellikleri')
                            ->relationship()->orderColumn('sort_order')->defaultItems(0)
                            ->addActionLabel('Özellik ekle')->reorderableWithButtons()->columns(2)
                            ->schema([
                                TextInput::make('name')->label('Özellik adı')->placeholder('Örn. Renk')->required()->maxLength(100)->distinct(),
                                TextInput::make('value')->label('Değer')->placeholder('Örn. Mavi')->required()->maxLength(500),
                            ]),
                    ]),
                Tab::make('Görseller')
                    ->schema([
                        CatalogFields::image('gallery', 'Ürün görselleri')
                            ->multiple()->appendFiles()->reorderable()->panelLayout('grid')
                            ->hint('İlk görsel kapaktır. Sıralamak için sürükleyin.')
                            ->reorderUploadedFilesUsing(self::orderGallery(...)),
                    ]),
                Tab::make('Arama motorları')
                    ->schema([
                        TextInput::make('meta_title')->label('SEO başlığı')->maxLength(160),
                        Textarea::make('meta_description')->label('SEO açıklaması')->maxLength(320),
                    ]),
            ]),
        ]);
    }

    /**
     * Yeni yüklemelerde geçici anahtarlar yerine kaydedilen medya kimliklerini kullanır.
     *
     * @param  array<string, string>  $rawState
     * @return array<string, string>
     */
    private static function orderGallery(Product $record, array $rawState): array
    {
        $ids = $record->media()->where('collection_name', 'gallery')->pluck('id', 'uuid');
        $ordered = [];
        foreach ($rawState as $uuid) {
            if (is_string($uuid) && isset($ids[$uuid])) {
                $ordered[$uuid] = $ids[$uuid];
            }
        }
        if ($ordered !== []) {
            Media::setNewOrder(array_values($ordered));
        }
        $record->unsetRelation('media');

        return array_combine(array_keys($ordered), array_keys($ordered));
    }
}
