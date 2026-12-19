<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

final class PerformanceSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('benchmark') || config('database.connections.mysql.host') !== '127.0.0.1' || DB::connection()->getDriverName() !== 'mysql' || DB::selectOne('select database() as db')->db !== 'ahmetoglu_app_benchmark') {
            throw new LogicException('Yalnızca yerel ölçüm veritabanına izin verilir.');
        }
        foreach (['products', 'categories', 'pages', 'users', 'media'] as $table) {
            if (DB::table($table)->exists()) {
                throw new LogicException('Ölçüm tabloları boş olmalıdır.');
            }
        }
        $size = match (getenv('BENCH_SIZE') ?: 'small') {
            'small' => 1000,
            'medium' => 5000,
            'large' => 10000,
        };
        DB::transaction(function () use ($size): void {
            $groups = intdiv($size, 20);
            for ($i = 1; $i <= $groups; $i++) {
                DB::table('categories')->insert(['id' => $i, 'name' => "Grup $i", 'slug' => "grup-$i", 'parent_id' => $i > 10 ? intdiv($i - 11, 5) + 1 : null, 'is_active' => $i % 47 !== 0, 'description' => str_repeat('Elektrik ', 90)]);
                DB::table('pages')->insert(['title' => "Sayfa $i", 'slug' => "sayfa-$i", 'content' => '<p>Örnek içerik</p>', 'is_active' => $i % 27 !== 0]);
            }
            User::factory()->count(intdiv($size, 100))->create();
            for ($start = 1; $start <= $size; $start += 100) {
                $products = $links = $attrs = $media = [];
                for ($i = $start; $i < $start + 100; $i++) {
                    $productUuid = (string) Str::uuid();
                    $products[] = ['uuid' => $productUuid, 'id' => $i, 'name' => "Kablo $i", 'product_code' => "K-$i", 'slug' => "item-$i", 'is_active' => $i % 31 !== 0, 'deleted_at' => $i % 109 === 0 ? now() : null, 'short_description' => 'Örnek ürün', 'description' => str_repeat('Teknik açıklama ', 120), 'sort_order' => $i];
                    $links[] = ['product_id' => $i, 'category_id' => ($i - 1) % $groups + 1];
                    foreach (range(1, 10) as $j) {
                        $attrs[] = ['product_id' => $i, 'name' => "Özellik $j", 'value' => (string) ($i + $j), 'sort_order' => $j];
                    }
                    foreach (range(1, 3) as $j) {
                        $media[] = ['product_uuid' => $productUuid, 'model_type' => Product::class, 'model_id' => $i, 'uuid' => Str::uuid()->toString(), 'collection_name' => 'gallery', 'name' => 'örnek', 'file_name' => 'demo.webp', 'disk' => 'product_images', 'conversions_disk' => 'product_images', 'size' => 1024, 'manipulations' => '[]', 'custom_properties' => '[]', 'responsive_images' => '[]', 'generated_conversions' => '[]', 'order_column' => $j];
                    }
                }
                DB::table('products')->insert($products);
                DB::table('category_product')->insert($links);
                DB::table('product_attributes')->insert($attrs);
                DB::table('media')->insert($media);
            }
        });
    }
}
