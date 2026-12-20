<?php

use App\Models\Product;
use App\Services\NativeMysqlDump;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('PHP SQL yedeği Türkçe metin sıfır null JSON ve ürün UUID değerlerini geri yükler', function () {
    Storage::fake('local');
    $product = Product::factory()->create([
        'name' => "Türkçe ' ürün\nikinci satır",
        'product_code' => '00017',
        'sort_order' => 0,
        'short_description' => null,
        'specifications' => [['name' => 'Renk', 'value' => 'Sarı', 'sort_order' => 0]],
    ]);
    $original = DB::table('products')->where('id', $product->id)->first();
    $path = Storage::disk('local')->path('native.sql');
    app(NativeMysqlDump::class)->dumpToFile($path);
    $sql = file_get_contents($path);
    expect($sql)->toContain('CREATE TABLE', 'INSERT INTO `products`', 'SET FOREIGN_KEY_CHECKS=1');

    DB::table('products')->where('id', $product->id)->delete();
    foreach (explode("\n", $sql) as $line) {
        if (str_starts_with($line, 'INSERT INTO `products`')) {
            DB::statement($line);
        }
    }
    expect((array) DB::table('products')->where('id', $product->id)->first())->toBe((array) $original);
});
