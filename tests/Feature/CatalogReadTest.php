<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('katalog toplamı sıfırı saklar, bağlantı ve durum değişikliklerinde yenilenir', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create();
    $total = fn (): int => $this->get('/urunler')->assertOk()->viewData('products')->total();
    expect($total())->toBe(0);
    expect(DB::table('catalog_totals')->where('id', 1)->value('total'))->toBe(0);
    $category->products()->attach($product);
    expect($total())->toBe(1);
    DB::flushQueryLog();
    DB::enableQueryLog();
    expect($total())->toBe(1);
    DB::disableQueryLog();
    expect(implode(' ', array_column(DB::getQueryLog(), 'query')))->not->toContain('COUNT(DISTINCT');
    DB::transaction(function () use ($product, $total) {
        DB::beginTransaction();
        $product->categories()->detach();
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
    DB::table('products')->where('id', $product->id)->update(['is_active' => false]);
    expect($total())->toBe(0);
    $product->refresh()->update(['is_active' => true]);
    expect($total())->toBe(1);
    $product->forceDelete();
    expect($total())->toBe(0);
});

test('arama toplamı ad ve kod değişikliklerine uyar, joker karakterler düz metindir', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['name' => 'Çelik kablo', 'product_code' => 'PK_123%']);
    $product->categories()->attach($category);
    $count = fn (string $q): int => $this->get(route('product.index', ['q' => $q]))->assertOk()->viewData('products')->total();
    expect($count('elik'))->toBe(1)->and($count('_12'))->toBe(1)->and($count('%'))->toBe(1)->and($count('yeni'))->toBe(0);
    $product->update(['product_code' => 'PK-123', 'name' => 'Yeni ürün']);
    expect($count('elik'))->toBe(0)->and($count('_12'))->toBe(0)->and($count('%'))->toBe(0)->and($count('yeni'))->toBe(1);
    expect(DB::table('catalog_totals')->count())->toBe(82);
});

test('süre dolunca ve tetikleyici desteği yokken canlı sayım yapılır', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $category->products()->attach(Product::factory()->create());
    $total = fn (): int => $this->get('/urunler')->assertOk()->viewData('products')->total();
    expect($total())->toBe(1);
    DB::table('catalog_totals')->where('id', 1)->update(['total' => 99, 'expires_at' => now()->subMinute()]);
    expect($total())->toBe(1);
    DB::table('catalog_totals')->where('id', 0)->delete();
    DB::table('catalog_totals')->where('id', 1)->update(['total' => 99]);
    expect($total())->toBe(1);
});

test('bağlantı sayacı yalnız ilgili değişiklikleri izler ve eksik sayaç doğrudan sayıma döner', function () {
    $product = Product::factory()->create();
    $category = Category::factory()->create(['is_active' => true]);
    $product->categories()->attach($category);
    $slot = 66 + DB::selectOne('SELECT MOD(CONNECTION_ID(), 16) AS slot')->slot;
    $revision = fn (): int => DB::table('catalog_totals')->where('id', $slot)->value('revision');
    $start = $revision();
    $product->update(['sort_order' => 42]);
    expect($revision())->toBe($start);
    $product->update(['name' => 'Yenilenen ürün']);
    expect($revision())->toBe($start + 1);
    $this->get('/urunler')->assertOk();
    DB::table('catalog_totals')->where('id', 1)->update(['total' => 55]);
    DB::table('catalog_totals')->where('id', $slot)->delete();
    expect($this->get('/urunler')->assertOk()->viewData('products')->total())->toBe(1);
});
