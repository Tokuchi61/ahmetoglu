<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(DatabaseMigrations::class);

test('katalog toplamı sıfırı saklar, bağlantı ve durum değişikliklerinde yenilenir', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create();
    $total = fn (): int => $this->get('/urunler')->assertOk()->viewData('products')->total();
    expect($total())->toBe(0);
    expect(Schema::hasTable('catalog_totals'))->toBeFalse();
    $product->update(['category_id' => $category->id]);
    expect($total())->toBe(1);
    DB::flushQueryLog();
    DB::enableQueryLog();
    expect($total())->toBe(1);
    DB::disableQueryLog();
    expect(implode(' ', array_column(DB::getQueryLog(), 'query')))->not->toContain('COUNT(DISTINCT');
    DB::transaction(function () use ($product, $total) {
        DB::beginTransaction();
        $product->update(['category_id' => null]);
        expect($total())->toBe(0);
        DB::rollBack();
        expect($total())->toBe(1);
    });
    $category->update(['is_active' => false]);
    expect($total())->toBe(0);
    $category->update(['is_active' => true]);
    expect($total())->toBe(1);
    $product->delete();
    expect($total())->toBe(0);
    $product->restore();
    expect($total())->toBe(1);
    $product->update(['is_active' => false]);
    expect($total())->toBe(0);
    $product->refresh()->update(['is_active' => true]);
    expect($total())->toBe(1);
    $product->forceDelete();
    expect($total())->toBe(0);
});

test('arama toplamı ad ve kod değişikliklerine uyar, joker karakterler düz metindir', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['name' => 'Çelik kablo', 'product_code' => 'PK_123%']);
    $product->update(['category_id' => ($category)->id]);
    $count = fn (string $q): int => $this->get(route('product.index', ['q' => $q]))->assertOk()->viewData('products')->total();
    expect($count('elik'))->toBe(1)->and($count('_12'))->toBe(1)->and($count('%'))->toBe(1)->and($count('yeni'))->toBe(0);
    $product->update(['product_code' => 'PK-123', 'name' => 'Yeni ürün']);
    expect($count('elik'))->toBe(0)->and($count('_12'))->toBe(0)->and($count('%'))->toBe(0)->and($count('yeni'))->toBe(1);
    expect(Schema::hasTable('catalog_totals'))->toBeFalse();
});

test('doğrudan SQL değişiklikleri kısa önbellek süresi dolunca canlı sayılır', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id]);
    $total = fn (): int => $this->get('/urunler')->assertOk()->viewData('products')->total();
    expect($total())->toBe(1);
    DB::table('products')->where('id', $product->id)->update(['is_active' => false]);
    expect($total())->toBe(1);
    $this->get(route('product.index', ['q' => $product->name]))->assertOk()
        ->assertViewHas('products', fn ($items): bool => $items->total() === 0);
    $this->travel(61)->seconds();
    expect($total())->toBe(0);
});

test('geri alınan işlem toplam önbelleğini kirletmez ve kesin silme toplamı yeniler', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id]);
    $total = fn (): int => $this->get('/urunler')->assertOk()->viewData('products')->total();
    expect($total())->toBe(1);
    DB::beginTransaction();
    $product->update(['is_active' => false]);
    expect($total())->toBe(0);
    DB::rollBack();
    expect($total())->toBe(1);
    $product->refresh()->forceDelete();
    expect($total())->toBe(0);
});
