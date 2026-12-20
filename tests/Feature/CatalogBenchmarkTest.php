<?php

use App\Models\Product;
use App\Services\Seo\TechnicalAuditService;
use App\Settings\SeoSettings;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(DatabaseMigrations::class);

test('katalog performans senaryoları', function () {
    config(['app.debug' => false]);
    $samples = max(1, min(500, (int) getenv('CATALOG_SAMPLES')));
    $productCount = getenv('CATALOG_LARGE') === '1' ? 50000 : 5000;
    $categories = [];
    for ($i = 1; $i <= 300; $i++) {
        $categories[] = DB::table('categories')->insertGetId(['name' => "Grup $i", 'slug' => "grup-$i", 'is_active' => true]);
    }
    foreach (array_chunk(range(1, $productCount), 250) as $positions) {
        $products = $images = [];
        foreach ($positions as $i) {
            $products[] = ['uuid' => (string) Str::uuid(), 'category_id' => $categories[($i - 1) % 300], 'name' => "Kablo $i", 'slug' => "item-$i", 'product_code' => "PK-$i", 'is_active' => true, 'sort_order' => $i, 'short_description' => str_repeat('test ', 18)];
        }
        DB::table('products')->insert($products);
        $ids = DB::table('products')->whereIn('sort_order', $positions)->get(['id', 'sort_order', 'uuid']);
        foreach ($ids as $product) {
            $position = $product->sort_order;
            $id = $product->id;
            if ($position <= 60 || $position > $productCount - 200) {
                foreach ([1, 2] as $order) {
                    $images[] = [
                        'uuid' => (string) Str::uuid(), 'product_uuid' => $product->uuid,
                        'model_type' => Product::class, 'model_id' => $id, 'collection_name' => 'gallery',
                        'name' => 'test', 'file_name' => 'test.webp', 'disk' => 'product_images',
                        'conversions_disk' => 'product_images', 'size' => 72000, 'manipulations' => '[]',
                        'custom_properties' => '[]', 'responsive_images' => '[]',
                        'generated_conversions' => '{"thumb":true,"detail":true}', 'order_column' => $order,
                    ];
                }
            }
        }
        if ($images !== []) {
            DB::table('media')->insert($images);
        }
    }

    foreach (['Düz', 'Ağaç', 'Galeri'] as $scenario) {
        if ($scenario === 'Ağaç') {
            foreach ($categories as $index => $id) {
                if ($index >= 10) {
                    DB::table('categories')->where('id', $id)->update(['parent_id' => $categories[intdiv($index - 10, 5)]]);
                }
            }
        }
        if ($scenario === 'Galeri') {
            $rows = [];
            $galleryLimit = getenv('TECHNICAL_SEO_BENCHMARK') === '1' ? $productCount : 48;
            foreach (DB::table('media')->where('order_column', 1)->orderBy('model_id')->limit($galleryLimit)->get() as $image) {
                $data = (array) $image;
                unset($data['id']);
                foreach (range(3, 12) as $order) {
                    $data['uuid'] = (string) Str::uuid();
                    $data['order_column'] = $order;
                    $rows[] = $data;
                }
            }
            DB::table('media')->insert($rows);
        }
        $paths = ['/urunler', '/urunler?per_page=48'];
        if ($scenario === 'Ağaç') {
            array_push($paths, '/urunler?page=410', '/urunler/grup-1', '/urunler?q=missing', '/urun/item-1');
            if (getenv('PUBLIC_SITE_BENCHMARK') === '1') {
                array_push($paths, '/', '/iletisim', '/referanslar', '/kataloglar');
            }
        }
        if ($scenario === 'Ağaç' && getenv('CATALOG_SEARCH_PROFILE') === '1') {
            $paths = ['/urunler?q=missing', '/urunler?q=Kablo', '/urunler?q=PK-497', '/urunler?q=ablo%20497'];
        } elseif (getenv('CATALOG_SEARCH_PROFILE') === '1') {
            continue;
        }
        foreach ($paths as $path) {
            if (getenv('CATALOG_DETAIL_ONLY') === '1' && $path !== '/urun/item-1') {
                continue;
            }
            $times = $sql = $memory = [];
            for ($i = ($samples > 1 ? -2 : 0); $i < $samples; $i++) {
                if (getenv('CATALOG_COLD') === '1') {
                    Cache::flush();
                }
                DB::flushQueryLog();
                DB::enableQueryLog();
                memory_reset_peak_usage();
                $start = memory_get_usage();
                $time = hrtime(true);
                $response = $this->get($path);
                $duration = (hrtime(true) - $time) / 1e6;
                $peak = memory_get_peak_usage() - $start;
                DB::disableQueryLog();
                $queries = DB::getQueryLog();
                if ($i === 0 && $path === '/urun/item-1' && getenv('CATALOG_SQL_PROFILE') === '1') {
                    foreach ($queries as $query) {
                        fprintf(STDERR, "%.2f ms %s\n", $query['time'], substr($query['query'], 0, 160));
                    }
                }
                if ($i === 0 && (in_array($path, ['/urunler', '/urun/item-1'], true) || str_contains($path, '?q=')) && getenv('CATALOG_EXPLAIN') === '1') {
                    foreach ($queries as $query) {
                        if (str_contains($query['query'], 'from `products`')) {
                            $plan = DB::select('EXPLAIN '.$query['query'], $query['bindings']);
                            foreach ($plan as $step) {
                                fprintf(STDERR, "Plan %s %s %s %s %s\n", $step->table, $step->type, $step->key, $step->rows, $step->Extra);
                            }
                        }
                    }
                }
                $response->assertOk();
                if ($i >= 0) {
                    $times[] = $duration;
                    $sql[] = array_sum(array_column($queries, 'time'));
                    $memory[] = $peak / 1048576;
                }
            }
            $bytes = strlen($response->getContent());
            if ($path === '/urunler') {
                expect($bytes)->toBeLessThan(65000);
                $response->assertViewHas('products', fn ($list): bool => $list->total() === $productCount);
            }
            if ($samples > 1) {
                sort($times);
                sort($sql);
                sort($memory);
                $median = (int) ceil($samples * .5) - 1;
                fprintf(STDERR, "%s %s p50=%.1f p95=%.1f p99=%.1f ort=%.1f SQL=%.1f ms sorgu=%d HTML=%d B bellek=%.2f MiB\n", $scenario, $path, $times[$median], $times[(int) ceil($samples * .95) - 1], $times[(int) ceil($samples * .99) - 1], array_sum($times) / $samples, $sql[$median], count($queries), $bytes, $memory[$median]);
            }
        }
    }

    if ($productCount === 5000 && getenv('TECHNICAL_SEO_BENCHMARK') === '1') {
        app(SeoSettings::class)->fill(['indexing_enabled' => true])->save();
        foreach (['Harita', 'Denetim'] as $operation) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            memory_reset_peak_usage();
            $start = memory_get_usage();
            $time = hrtime(true);
            if ($operation === 'Harita') {
                $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
                $count = substr_count($xml, '<url>');
            } else {
                $count = app(TechnicalAuditService::class)->report()['eligible'];
            }
            DB::disableQueryLog();
            expect($count)->toBe(5305);
            fprintf(STDERR, "%s %d adres %.1f ms sorgu=%d ek bellek=%.2f MiB\n", $operation, $count, (hrtime(true) - $time) / 1e6, count(DB::getQueryLog()), (memory_get_peak_usage() - $start) / 1048576);
        }
    }
})->skip(fn (): bool => getenv('RUN_CATALOG_CAPACITY_TESTS') !== '1', 'Katalog kapasite testi için RUN_CATALOG_CAPACITY_TESTS=1 gerekir.')->group('catalog-capacity');
