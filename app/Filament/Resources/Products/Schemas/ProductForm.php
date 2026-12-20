<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Schemas\CatalogFields;
use App\Filament\Schemas\Seo\SeoFields;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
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
            CatalogFields::slug()->live(onBlur: true),
            TextInput::make('product_code')->live(onBlur: true)->label('Ürün kodu')->nullable()->maxLength(100)->unique(ignoreRecord: true),
            Select::make('category_id')->live(onBlur: true)->label('Kategori')->relationship('category', 'name')
                ->options(fn (): array => Category::parentOptions())->searchable()->preload()->required(),
        ];
        $general = Section::make('Genel bilgiler')->columns(['default' => 1, 'sm' => 2])->schema($fields);

        return $schema->columns(1)->components([
            Tabs::make('Ürün')->tabs([
                Tab::make('Ürün bilgileri')
                    ->schema([
                        Grid::make(['default' => 1, 'lg' => 3])->schema([
                            Group::make()->columnSpan(['default' => 1, 'lg' => 2])->schema([
                                $general,
                                Textarea::make('short_description')->live(onBlur: true)->label('Kısa açıklama')->maxLength(16000)
                                    ->helperText('Boş bırakırsanız detaylı açıklamadan otomatik bir özet gösterilir.'),
                                RichEditor::make('description')->live(onBlur: true)->label('Detaylı açıklama')->fileAttachments(false)->maxLength(100000)->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3', 'bulletList', 'orderedList'], ['undo', 'redo']]),
                            ]),
                            Section::make('Yayın ve sıralama')->columnSpan(1)->schema([
                                Toggle::make('is_featured')->label('Öne çıkar')->default(false),
                                Toggle::make('is_active')->label('Aktif')->default(true),
                                CatalogFields::sortOrder(),
                            ]),
                        ]),
                    ]),
                Tab::make('Özellikler')
                    ->schema([
                        Repeater::make('specifications')->label('Ürün özellikleri')
                            ->defaultItems(0)->maxItems(100)
                            ->mutateDehydratedStateUsing(fn (?array $state): array => array_map(fn (array $entry, int $index): array => [...$entry, 'sort_order' => $index + 1], array_values($state ?? []), array_keys(array_values($state ?? []))))
                            ->addActionLabel('Özellik ekle')->reorderableWithButtons()->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextInput::make('name')->label('Özellik adı')->placeholder('Örn. Renk')->datalist(fn (): array => once(fn (): array => Product::query()->select('specifications')->latest('id')->limit(100)->get()->flatMap(fn (Product $product): array => array_column($product->specifications ?? [], 'name'))->unique()->sort()->take(100)->values()->all()))->required()->maxLength(100)->distinct(),
                                TextInput::make('value')->label('Değer')->placeholder('Örn. Mavi')->required()->maxLength(500),
                            ]),
                    ]),
                Tab::make('Görseller')
                    ->columns(['default' => 1, 'lg' => 3])->schema([
                        Section::make('Galeri')->columnSpan(['default' => 1, 'lg' => 2])->schema([
                            CatalogFields::image('gallery', 'Ürün görselleri')->live()
                                ->multiple()->appendFiles()->reorderable()->panelLayout('grid')
                                ->hint('İlk görsel kapaktır. Sıralamak için sürükleyin.')
                                ->customProperties(function (TemporaryUploadedFile $file, $livewire): array {
                                    $key = array_search($file, $livewire->data['gallery'] ?? [], true);

                                    return ['alt' => $key === false ? null : ($livewire->data['gallery_alt'][$key] ?? null)];
                                })
                                ->reorderUploadedFilesUsing(self::orderMedia(...)),
                        ]),
                        Section::make('Alternatif metinler')->columnSpan(1)->description('Görseller için kısa ve açıklayıcı metinler girin.')->schema(function ($livewire): array {
                            $inputs = [];
                            foreach (array_keys($livewire->data['gallery'] ?? []) as $key) {
                                $inputs[] = TextInput::make("gallery_alt.$key")->label((count($inputs) + 1).'. görselin alternatif metni')->maxLength(255)->rules(['nullable', 'string'])->dehydrated(false);
                            }

                            return $inputs;
                        }),
                    ]),
                Tab::make('Teknik belgeler')->columns(['default' => 1, 'lg' => 2])->schema([
                    Section::make('Belge yükleme')->columnSpan(1)->schema([
                        SpatieMediaLibraryFileUpload::make('documents')->collection('documents')->disk('product_documents')->visibility('public')->label('PDF belgeleri')->multiple()->appendFiles()->reorderable()->acceptedFileTypes(['application/pdf'])->rules(['mimes:pdf', 'extensions:pdf'])->maxSize(5120)->maxFiles(10)->helperText('En fazla 10 PDF yükleyebilirsiniz. Her dosya en fazla 5 MB olabilir. Belgeler herkese açıktır.')
                            ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file): string => Str::uuid().'.pdf')
                            ->reorderUploadedFilesUsing(fn (Product $record, array $rawState): array => self::orderMedia($record, $rawState, 'documents')),
                    ]),
                    Section::make('Belge kuralları')->columnSpan(1)->description('En fazla 10 PDF ekleyebilirsiniz. Dosya başına sınır 5 MB. Belgeler herkese açıktır.')->schema([]),
                ]),
                Tab::make('SEO ve Paylaşım')->schema(SeoFields::components('product')),
            ]),
        ]);
    }

    /**
     * Yeni yüklemelerde geçici anahtarlar yerine kaydedilen medya kimliklerini kullanır.
     *
     * @param  array<string, string>  $rawState
     * @return array<string, string>
     */
    private static function orderMedia(Product $record, array $rawState, string $collection = 'gallery'): array
    {
        $ids = $record->media()->where('collection_name', $collection)->pluck('id', 'uuid');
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
