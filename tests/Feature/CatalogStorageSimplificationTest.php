<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

uses(DatabaseMigrations::class);

test('yeni kurulumda eski katalog tabloları ve tetikleyiciler bulunmaz', function () {
    foreach (['category_product', 'product_attributes', 'related_products', 'catalog_totals', 'content_file_cleanups'] as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }
    expect(Schema::hasTable('slug_histories'))->toBeTrue();
    foreach (['product_transfers', 'product_transfer_rows', 'product_transfer_media'] as $table) {
        expect(Schema::hasTable($table))->toBeFalse();
    }
    expect(DB::table('information_schema.TRIGGERS')->where('TRIGGER_SCHEMA', DB::getDatabaseName())->where('TRIGGER_NAME', 'like', 'catalog_parallel_%')->count())->toBe(0);
});

test('ürünleri olan kategori kalıcı silinemez ve JSON özellikleri doğrulanır', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->for($category, 'category')->create();
    expect(fn () => $category->forceDelete())->toThrow(ValidationException::class);
    expect(fn () => $product->update(['specifications' => [['name' => 'Renk', 'value' => ['geçersiz']]]]))->toThrow(ValidationException::class);
    expect($product->fresh()->specifications)->toBeEmpty();
});
