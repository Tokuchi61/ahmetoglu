<?php

use App\Models\Category;
use App\Models\Product;
use App\Settings\GeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('kart sayısı büyüdüğünde sorgu sayısı sabit ve detay metni yalnızca gerektiğinde yüklenir', function () {
    $category = Category::factory()->create(['is_active' => true, 'description' => 'Seçili açıklama']);
    $items = Product::factory()->count(50)->create(['short_description' => 'Özet', 'description' => 'Uzun metin']);
    $category->products()->attach($items);
    $items[0]->update(['short_description' => null]);
    $this->get('/urunler')->assertOk();
    foreach ([12, 48] as $size) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get('/urunler?per_page='.$size)->assertOk();
        DB::disableQueryLog();
        expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(5);
        $products = $response->viewData('products');
        expect($products->count())->toBe($size)->and($products[0]->short_description)->toBe('Uzun metin')->and($products[1]->description)->toBeNull();
    }
    $this->get(route('category.show', $category->slug))->assertSee('Seçili açıklama');
    $category->update(['is_active' => false]);
    $this->get('/urunler')->assertDontSee($items[1]->name);
});

test('bozuk sayfalama ilk sayfaya döner ve bakım yanıtları güvenli başlıkları korur', function () {
    foreach (['999999999999999999', '-1', '0'] as $page) {
        $response = $this->get('/urunler?page='.$page)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        expect($response->viewData('products')->currentPage())->toBe(1);
    }
    app(GeneralSettings::class)->fill(['maintenance_mode' => true])->save();
    $this->get('/')->assertStatus(503)->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('medya raporu dosyaları silmeden kayıtsız klasörü ve eksik asıl dosyayı bulur', function () {
    $disk = Storage::fake('product_images');
    Storage::fake('category_images');
    $disk->put('999/999/demo.jpg', 'örnek');
    $product = Product::factory()->create();
    $media = $product->addMedia(UploadedFile::fake()->image('deneme.png'))->toMediaCollection('gallery');
    $disk->delete($media->getPathRelativeToRoot());
    $this->artisan('catalog:media-report')->expectsOutputToContain('Eksik asıl dosya')->expectsOutputToContain('Kayıtsız medya klasörü')->expectsOutputToContain('Bulgu sayısı · 2')->assertSuccessful();
    $disk->assertExists('999/999/demo.jpg');
});
