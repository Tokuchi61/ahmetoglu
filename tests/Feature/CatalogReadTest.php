<?php

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductTotalCache;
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

test('boş arama sonucu tekrar ürün sorgusu yapmaz ve yayımlanan eşleşmeyle güncellenir', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->for($category)->create(['name' => 'Kırmızı kontaktör', 'is_active' => false]);
    $url = route('product.index', ['q' => 'kontaktör']);
    $this->get($url)->assertOk()->assertViewHas('products', fn ($items): bool => $items->total() === 0);

    DB::enableQueryLog();
    DB::flushQueryLog();
    try {
        $this->get($url)->assertOk()->assertViewHas('products', fn ($items): bool => $items->total() === 0);
        expect(collect(DB::getQueryLog())->contains(fn (array $query): bool => str_contains($query['query'], 'from `products`')))->toBeFalse();
    } finally {
        DB::disableQueryLog();
    }

    $product->update(['is_active' => true]);
    $this->get($url)->assertOk()->assertViewHas('products', fn ($items): bool => $items->total() === 1 && $items->first()->is($product));
});

test('arama toplamı kategori kapsamını ve sonraki sayfanın toplamını korur', function () {
    $first = Category::factory()->create(['is_active' => true]);
    $second = Category::factory()->create(['is_active' => true]);
    Product::factory()->count(12)->for($first)->create(['name' => 'Klemens A']);
    $other = Product::factory()->for($second)->create(['name' => 'Klemens Z']);

    $this->get(route('category.show', ['slug' => $first->slug, 'q' => 'Klemens']))->assertOk()
        ->assertViewHas('products', fn ($items): bool => $items->total() === 12 && $items->count() === 12 && ! $items->hasMorePages());
    $this->get(route('product.index', ['q' => 'Klemens', 'sort' => 'az', 'page' => 2]))->assertOk()
        ->assertViewHas('products', fn ($items): bool => $items->total() === 13 && $items->count() === 1 && $items->first()->is($other));
    $this->get(route('product.index', ['q' => 'Klemens', 'page' => 500]))->assertOk()
        ->assertViewHas('products', fn ($items): bool => $items->total() === 13 && $items->isEmpty());
});

test('çok sayıda arama sabit sayıda önbellek kaydı tutar ve çakışan toplamları karıştırmaz', function () {
    config(['cache.default' => 'database']);
    $totals = app(ProductTotalCache::class);

    foreach (range(1, 80) as $number) {
        expect($totals->remember([1], 'terim-'.$number, fn (): int => $number))->toBe($number);
    }
    foreach (range(1, 80) as $number) {
        expect($totals->remember([1], 'terim-'.$number, fn (): int => $number))->toBe($number);
    }

    expect(DB::table('cache')->where('key', 'like', '%product-total:%:search:%')->count())
        ->toBeGreaterThan(0)->toBeLessThanOrEqual(32);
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
