<?php

namespace App\Filament\Schemas;

use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class CatalogSchemas
{
    public static function form(Schema $schema, string $model): Schema
    {
        $product = $model === Product::class;
        $category = $model === Category::class;
        $name = TextInput::make('name')->label('Ad')->required()->maxLength(255);
        if ($product) {
            $name->live(onBlur: true)->afterStateUpdated(function (?string $state, ?string $old, Get $get, Set $set, string $operation): void {
                if ($operation !== 'create' || (filled($get('slug')) && $get('slug') !== Product::suggestSlug($old))) {
                    return;
                }

                $set('slug', Product::suggestSlug($state));
            });
        }

        $fields = [
            $name,
            TextInput::make('slug')->label('Kalıcı bağlantı')
                ->helperText('Boş bırakırsanız addan oluşturulur.')->required(fn (string $operation): bool => $operation === 'edit')->maxLength(180)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')->unique(ignoreRecord: true),
        ];
        if ($category) {
            $fields[] = Select::make('parent_id')->label('Üst kategori')->searchable()
                ->options(fn (?Category $record): array => Category::parentOptions($record?->id))->columnSpanFull();
        }
        if ($product) {
            $fields[] = TextInput::make('product_code')->label('Ürün kodu')->nullable()->maxLength(100)->unique(ignoreRecord: true);
            $fields[] = Select::make('categories')->label('Kategoriler')->multiple()->relationship('categories', 'name')
                ->options(fn (): array => Category::parentOptions())->searchable()->preload()->required();
            $fields[] = Select::make('relatedProducts')->label('İlgili ürünler')->multiple()->relationship('relatedProducts', 'name', ignoreRecord: true)->searchable()->preload()->columnSpanFull();
            $fields[] = Toggle::make('is_featured')->label('Öne çıkar')->default(false);
        }
        $fields[] = Toggle::make('is_active')->label('Aktif')->default($product);
        $fields[] = TextInput::make('sort_order')->label('Sıra')->integer()->minValue(0)->maxValue(2147483647)->default(0)->required();
        if ($category) {
            $fields[] = Textarea::make('description')->label('Açıklama')->maxLength(5000)->columnSpanFull();
            $fields[] = self::image('cover', 'Kategori görseli', 'category_images');
        }
        $general = Section::make('Genel bilgiler')->columns(2)->schema($fields);
        if (! $product) {
            return $schema->columns(1)->components([$general]);
        }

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
                        self::image('gallery', 'Ürün görselleri')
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

    private static function image(string $name, string $label, string $disk = 'product_images'): SpatieMediaLibraryFileUpload
    {
        return SpatieMediaLibraryFileUpload::make($name)->label($label)->collection($name)->disk($disk)->visibility('public')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120)->rules(['image', 'dimensions:max_width=5000,max_height=5000'])
            ->validationMessages(['image' => 'Geçerli bir görsel yükleyin.', 'file' => 'Geçerli bir dosya yükleyin.', 'mimetypes' => 'Yalnızca JPEG, PNG veya WebP yükleyebilirsiniz.', 'max' => 'Görsel en fazla 5 MB olabilir.', 'dimensions' => 'Görsel en fazla 5000 × 5000 piksel olabilir.'])
            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::uuid().'.'.$file->guessExtension())
            ->helperText('JPEG, PNG veya WebP. Görsel başına en fazla 5 MB ve 5000 × 5000 piksel.')->columnSpanFull();
    }
}
