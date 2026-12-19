<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductCatalogSeeder extends Seeder
{
    private const GROUPS = [
        'KBL' => ['Kablo ve İletkenler', 'Tesisat Kabloları', 'Enerji Kabloları', 'Data Kabloları'],
        'SLT' => ['Şalt Malzemeleri', 'Otomatik Sigortalar', 'Kaçak Akım Röleleri', 'Kontaktörler'],
        'AYD' => ['Aydınlatma', 'LED Ampuller', 'LED Paneller', 'Dış Mekân Aydınlatma'],
        'PNO' => ['Pano ve Dağıtım', 'Dağıtım Panoları', 'Klemensler', 'Pano Aksesuarları'],
        'TES' => ['Tesisat Malzemeleri', 'Anahtar ve Prizler', 'Kablo Kanalları', 'Bağlantı Elemanları'],
    ];

    private const IMAGES = ['catalog-sample.webp', 'electrical-panel.webp'];

    /** @var array<string, Media> */
    private array $imageTemplates = [];

    public function run(): void
    {
        foreach (self::IMAGES as $image) {
            if (! is_readable(public_path('images/home/'.$image))) {
                throw new RuntimeException('Örnek görsel bulunamadı · '.$image);
            }
        }
        $products = [];
        foreach (self::GROUPS as $prefix => $names) {
            $parent = null;
            foreach ($names as $groupIndex => $name) {
                $category = Category::withTrashed()->firstOrCreate(['slug' => Str::slug($name)], [
                    'name' => $name,
                    'parent_id' => $groupIndex === 0 ? null : $parent->id,
                    'description' => $name.' ürün grubu için temsili katalog.',
                    'is_active' => true,
                    'sort_order' => $groupIndex,
                    ...$this->seo($name, 'urunler/'.Str::slug($name)),
                ]);
                if ($groupIndex === 0) {
                    $parent = $category;
                }
                if ($category->trashed()) {
                    continue;
                }
                $this->images($category, 'cover', $name);
                $this->images($category, 'social_image', $name);
                for ($index = 1; $index <= 10; $index++) {
                    $number = $groupIndex * 10 + $index;
                    $code = sprintf('DEMO-%s-%02d', $prefix, $number);
                    $title = $name.' Model '.str_pad((string) $index, 2, '0', STR_PAD_LEFT);
                    $product = Product::withTrashed()->firstOrCreate(['product_code' => $code], [
                        'name' => $title,
                        'short_description' => $title.' için örnek teknik ürün bilgisi.',
                        'description' => '<h2>'.$title.'</h2><p>Bu kayıt katalog ve aktarım özelliklerini denemek için hazırlanmış temsili bir üründür. Görseller temsilidir.</p><h3>Kullanım alanları</h3><p>Konut, ticari yapı ve pano uygulamalarında örnek kullanım.</p>',
                        'is_active' => true,
                        'is_featured' => $index === 1,
                        'sort_order' => $number,
                        ...$this->seo($title, 'urun/'.Str::slug($title)),
                    ]);
                    if ($product->trashed()) {
                        continue;
                    }
                    if ($product->wasRecentlyCreated) {
                        $product->categories()->sync([$category->id]);
                        $product->specifications()->createMany([
                            ['name' => 'Ürün serisi', 'value' => $prefix, 'sort_order' => 1],
                            ['name' => 'Model', 'value' => 'Model '.$index, 'sort_order' => 2],
                            ['name' => 'Anma gerilimi', 'value' => '230 V', 'sort_order' => 3],
                            ['name' => 'Koruma sınıfı', 'value' => $index % 2 === 0 ? 'IP44' : 'IP20', 'sort_order' => 4],
                        ]);
                    }
                    $this->images($product, 'gallery', $title);
                    $this->images($product, 'social_image', $title);
                    if (! $product->hasMedia('documents')) {
                        $product->addMediaFromString($this->technicalDocument())
                            ->usingFileName('ornek-teknik-bilgi.pdf')->usingName($title.' örnek teknik belge')
                            ->toMediaCollection('documents');
                        $product->unsetRelation('media');
                    }
                    $products[] = $product;
                }
            }
        }
        foreach ($products as $index => $product) {
            if (! $product->relatedProducts()->exists()) {
                $product->relatedProducts()->sync([
                    $products[($index + 1) % count($products)]->id,
                    $products[($index + 2) % count($products)]->id,
                ]);
            }
        }
    }

    /** @return array<string, string|bool|int> */
    private function seo(string $name, string $path): array
    {
        return [
            'meta_title' => Str::limit($name, 150, ''),
            'meta_description' => $name.' hakkında örnek ürün bilgileri, teknik özellikler ve temsili görseller.',
            'focus_keyword' => $name,
            'og_title' => $name.' | Ahmetoğlu',
            'og_description' => $name.' ürün grubunu ve teknik detaylarını inceleyin.',
            'og_image_alt' => $name.' temsili katalog görseli',
            'canonical_url' => rtrim(config('app.url'), '/').'/'.$path,
            'is_indexable' => 1,
            'is_followable' => 1,
            'use_title_suffix' => true,
            'custom_social' => true,
        ];
    }

    private function technicalDocument(): string
    {
        $stream = 'BT /F1 14 Tf 40 780 Td (Ornek teknik belge - temsilidir.) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }

    private function images(Product|Category $record, string $collection, string $name): void
    {
        $images = $collection === 'gallery' ? self::IMAGES : [self::IMAGES[0]];
        foreach ($images as $index => $image) {
            if ($record->getMedia($collection)->contains('file_name', $image)) {
                continue;
            }
            $key = $record::class.'/'.$collection.'/'.$image;
            $adder = $record->addMedia(public_path('images/home/'.$image))->preservingOriginal()
                ->withCustomProperties(['alt' => $name.' temsili görsel '.($index + 1)]);
            if (isset($this->imageTemplates[$key])) {
                $adder->copyingConversionsFrom($this->imageTemplates[$key]);
            }
            $media = $adder->toMediaCollection($collection);
            $this->imageTemplates[$key] ??= $media;
            $record->unsetRelation('media');
        }
    }
}
