<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Services\ProductSpreadsheetImport;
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
        expect(Schema::hasTable($table))->toBeTrue();
    }
    expect(DB::table('information_schema.TRIGGERS')->where('TRIGGER_SCHEMA', DB::getDatabaseName())->where('TRIGGER_NAME', 'like', 'catalog_parallel_%')->count())->toBe(0);
});

test('kategori importu tek kategoriyle değişir çoklu seçimde ürün ve özellikler geri alınır', function () {
    $first = Category::factory()->create();
    $second = Category::factory()->create();
    $product = Product::factory()->for($first, 'category')->create(['specifications' => [['name' => 'Renk', 'value' => 'Mavi', 'sort_order' => 1]]]);
    $import = new ProductSpreadsheetImport(ProductTransfer::factory()->create());
    $fields = ['product_code' => $product->product_code, 'product_uuid' => $product->uuid, 'name' => 'Değişmiş ürün', 'category_slug' => $first->slug.'|'.$second->slug];

    expect($import->processData($fields))->toContain('bir kategori');
    expect($product->fresh()->name)->toBe($product->name)->and($product->fresh()->specifications)->toBe($product->specifications);
    $fields['category_slug'] = $second->slug;
    expect($import->processData($fields))->toBeNull();
    expect($product->fresh()->category_id)->toBe($second->id);
});

test('ürünleri olan kategori kalıcı silinemez ve JSON özellikleri doğrulanır', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->for($category, 'category')->create();
    expect(fn () => $category->forceDelete())->toThrow(ValidationException::class);
    expect(fn () => $product->update(['specifications' => [['name' => 'Renk', 'value' => ['geçersiz']]]]))->toThrow(ValidationException::class);
    expect($product->fresh()->specifications)->toBeEmpty();
});
