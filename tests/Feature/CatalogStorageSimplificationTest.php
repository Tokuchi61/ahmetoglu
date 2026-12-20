<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductTransfer;
use App\Services\ProductSpreadsheetImport;
use Illuminate\Database\Schema\Blueprint;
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

test('eski tek kategori ve sıralı özellikler UUID değişmeden yeni sütunlara taşınır', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->create();
    prepareLegacyProductStorage();
    DB::table('category_product')->insert(['category_id' => $category->id, 'product_id' => $product->id]);
    DB::table('product_attributes')->insert([
        ['product_id' => $product->id, 'name' => 'Boy', 'value' => '10 m', 'sort_order' => 2],
        ['product_id' => $product->id, 'name' => 'Renk', 'value' => 'Mavi', 'sort_order' => 1],
    ]);

    (require database_path('migrations/2026_12_20_001118_simplify_product_catalog_storage.php'))->up();

    $restored = $product->fresh();
    expect($restored->uuid)->toBe($product->uuid)->and($restored->category_id)->toBe($category->id)
        ->and($restored->specifications)->toBe([
            ['name' => 'Renk', 'value' => 'Mavi', 'sort_order' => 1],
            ['name' => 'Boy', 'value' => '10 m', 'sort_order' => 2],
        ]);
    expect(Schema::hasTable('product_attributes'))->toBeFalse();
});

test('çok kategorili eski kayıtlar sessiz veri kaybı yerine geçişi durdurur', function () {
    $categories = Category::factory()->count(2)->create();
    $product = Product::factory()->create();
    prepareLegacyProductStorage();
    DB::table('category_product')->insert($categories->map(fn (Category $category): array => ['category_id' => $category->id, 'product_id' => $product->id])->all());

    expect(fn () => (require database_path('migrations/2026_12_20_001118_simplify_product_catalog_storage.php'))->up())->toThrow(RuntimeException::class, 'Birden fazla');
    expect(DB::table('category_product')->count())->toBe(2);
    expect(Schema::hasColumn('products', 'category_id'))->toBeFalse();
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

function prepareLegacyProductStorage(): void
{
    Schema::table('products', function (Blueprint $table): void {
        $table->dropForeign(['category_id']);
        $table->dropIndex('products_category_visibility');
        $table->dropColumn(['category_id', 'specifications']);
    });
    Schema::create('category_product', function (Blueprint $table): void {
        $table->unsignedBigInteger('category_id');
        $table->unsignedBigInteger('product_id');
        $table->primary(['category_id', 'product_id']);
    });
    Schema::create('product_attributes', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('product_id');
        $table->string('name');
        $table->string('value');
        $table->unsignedInteger('sort_order');
    });
}
