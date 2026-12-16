<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ProductCatalogSeeder extends Seeder
{
    private const array IMAGES = [
        'images/home/catalog-sample.webp',
        'images/home/electrical-panel.webp',
    ];

    private const array GROUPS = [
        'KBL' => [
            'name' => 'Kablo ve İletkenler',
            'description' => 'Tesisat, enerji dağıtımı ve bağlantı uygulamaları için kablo çeşitleri.',
            'series' => [
                ['Tek Damarlı Tesisat Kablosu', 'Kesit', ['1,5 mm²', '2,5 mm²', '4 mm²']],
                ['Çok Telli Bakır İletken', 'Kesit', ['6 mm²', '10 mm²', '16 mm²']],
                ['Esnek Bağlantı Kablosu', 'Damar ve kesit', ['2 × 0,75 mm²', '2 × 1 mm²', '2 × 1,5 mm²']],
                ['Enerji Kablosu', 'Damar ve kesit', ['3 × 2,5 mm²', '3 × 4 mm²', '3 × 6 mm²']],
                ['Ağ Kablosu', 'Uzunluk', ['5 m', '10 m', '20 m']],
            ],
        ],
        'SLT' => [
            'name' => 'Şalt Malzemeleri',
            'description' => 'Elektrik panoları için anahtarlama ve koruma elemanları.',
            'series' => [
                ['Otomatik Sigorta', 'Anma akımı', ['10 A', '16 A', '25 A']],
                ['Kaçak Akım Rölesi', 'Anma akımı', ['25 A', '40 A', '63 A']],
                ['Modüler Kontaktör', 'Anma akımı', ['20 A', '25 A', '40 A']],
                ['Pano Tipi Sinyal Lambası', 'Renk', ['Kırmızı', 'Yeşil', 'Sarı']],
                ['Yük Ayırıcı', 'Anma akımı', ['40 A', '63 A', '100 A']],
            ],
        ],
        'AYD' => [
            'name' => 'Aydınlatma',
            'description' => 'İç ve dış mekânlar için LED aydınlatma ürünleri.',
            'series' => [
                ['LED Ampul', 'Güç', ['7 W', '9 W', '12 W']],
                ['Gömme LED Panel', 'Güç', ['6 W', '12 W', '18 W']],
                ['LED Projektör', 'Güç', ['30 W', '50 W', '100 W']],
                ['Ray Spot', 'Renk sıcaklığı', ['3000 K', '4000 K', '6500 K']],
                ['Şerit LED', 'Uzunluk', ['1 m', '3 m', '5 m']],
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::IMAGES as $image) {
            if (! is_readable(public_path($image))) {
                throw new RuntimeException("Örnek katalog görseli okunamadı: {$image}");
            }
        }

        $order = 0;
        foreach (self::GROUPS as $prefix => $group) {
            $category = Category::withTrashed()->firstOrCreate(['slug' => Str::slug($group['name'])], [
                'name' => $group['name'],
                'description' => $group['description'],
                'sort_order' => ++$order,
                'is_active' => true,
            ]);
            if ($category->trashed()) {
                continue;
            }
            if (! $category->hasMedia('cover')) {
                $category->addMedia(public_path(self::IMAGES[0]))->preservingOriginal()->toMediaCollection('cover');
            }

            $position = 0;
            foreach ($group['series'] as [$type, $attribute, $values]) {
                foreach ($values as $value) {
                    $position++;
                    $code = sprintf('DEMO-%s-%02d', $prefix, $position);
                    $product = DB::transaction(function () use ($category, $code, $type, $attribute, $value, $position): Product {
                        $name = "{$type} – {$value}";
                        $product = Product::withTrashed()->firstOrCreate(['product_code' => $code], [
                            'name' => $name,
                            'short_description' => "{$type} için {$value} seçeneği.",
                            'description' => "<p>{$name}, {$category->name} grubundaki örnek katalog ürünüdür. Görseller temsilidir.</p>",
                            'sort_order' => $position,
                            'is_active' => true,
                            'is_featured' => $position === 1,
                        ]);
                        if ($product->wasRecentlyCreated) {
                            $product->categories()->attach($category);
                            $product->specifications()->createMany([
                                ['name' => 'Ürün tipi', 'value' => $type, 'sort_order' => 1],
                                ['name' => $attribute, 'value' => $value, 'sort_order' => 2],
                            ]);
                        }

                        return $product;
                    });

                    if ($product->trashed()) {
                        continue;
                    }
                    $files = $product->getMedia('gallery')->pluck('file_name');
                    foreach (self::IMAGES as $image) {
                        if (! $files->contains(basename($image))) {
                            $product->addMedia(public_path($image))->preservingOriginal()->toMediaCollection('gallery');
                        }
                    }
                }
            }
        }
    }
}
