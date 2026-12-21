<?php

use App\Models\Category;
use App\Models\Product;
use App\Settings\GeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('kart sayısı büyüdüğünde sorgu sayısı sabit ve kartlar açıklama yüklemez', function (string $sessionDriver, int $sessionQueryCount) {
    config(['session.driver' => $sessionDriver, 'session.lottery' => [0, 100]]);
    $category = Category::factory()->create(['is_active' => true, 'description' => 'Seçili açıklama']);
    $items = Product::factory()->count(50)->create(['description' => 'Uzun metin']);
    Product::whereKey($items->modelKeys())->update(['category_id' => $category->id]);
    $this->get('/urunler')->assertOk();
    foreach ([12, 48] as $size) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get('/urunler?per_page='.$size)->assertOk();
        DB::disableQueryLog();
        $queries = collect(DB::getQueryLog());
        $visitWrites = $queries->filter(fn (array $query): bool => str_starts_with($query['query'], 'insert into `view_counts`'));
        $sessionQueries = $queries->filter(fn (array $query): bool => preg_match('/^(?:select .* from|insert into|update) `sessions`\s/i', $query['query']) === 1);
        expect($visitWrites)->toHaveCount(1);
        expect($sessionQueries)->toHaveCount($sessionQueryCount);
        $catalogQueries = $queries->diffKeys($visitWrites)->diffKeys($sessionQueries);
        $this->assertLessThanOrEqual(5, $catalogQueries->count(), $catalogQueries->pluck('query')->implode("\n"));
        $products = $response->viewData('products');
        expect($products->count())->toBe($size)->and($products[0]->getAttributes())->not->toHaveKeys(['description']);
    }
    $this->get(route('category.show', $category->slug))->assertSee('Seçili açıklama');
    $category->update(['is_active' => false]);
    $this->get('/urunler')->assertDontSee($items[1]->name);
})->with([['array', 0], ['database', 2]]);

test('bozuk sayfalama ilk sayfaya döner ve bakım yanıtları güvenli başlıkları korur', function () {
    foreach (['999999999999999999', '-1', '0'] as $page) {
        $response = $this->get('/urunler?page='.$page)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        expect($response->viewData('products')->currentPage())->toBe(1);
    }
    app(GeneralSettings::class)->fill(['maintenance_mode' => true])->save();
    $this->get('/')->assertStatus(503)->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('medya raporu dosyaları silmeden kayıtsız klasörü ve eksik asıl dosyayı bulur', function () {
    Storage::fake('public');
    Storage::fake('local');
    $disk = Storage::fake('product_images');
    Storage::fake('category_images');
    $disk->put('999/999/demo.jpg', 'örnek');
    $product = Product::factory()->create();
    $media = $product->addMedia(UploadedFile::fake()->image('deneme.png'))->toMediaCollection('gallery');
    $disk->delete($media->getPathRelativeToRoot());
    $this->artisan('catalog:media-report')->expectsOutputToContain('Eksik asıl dosya')->expectsOutputToContain('Kayıtsız medya klasörü')->expectsOutputToContain('Bulgu sayısı · 2')->assertSuccessful();
    $disk->assertExists('999/999/demo.jpg');
});

test('indeks sırası ve toplam, çakışan kategorilerde aynı ürün kümesini gösterir', function () {
    $categories = Category::factory()->count(2)->create(['is_active' => true]);
    $items = Product::factory()->count(16)->create(['is_active' => true, 'sort_order' => 5, 'is_featured' => false]);
    foreach ($categories as $category) {
        Product::whereKey($items->modelKeys())->update(['category_id' => $category->id]);
    }

    $items[15]->update(['is_featured' => true, 'sort_order' => 100]);
    $items[14]->update(['sort_order' => 1]);
    $items[13]->update(['is_active' => false]);
    $items[12]->delete();
    Product::factory()->create(['is_active' => true, 'is_featured' => true]);

    $first = $this->get('/urunler')->assertOk()->viewData('products');
    $second = $this->get('/urunler?page=2')->assertOk()->viewData('products');
    expect($first->total())->toBe(14)->and($second->total())->toBe(14)
        ->and([...$first->pluck('id'), ...$second->pluck('id')])
        ->toBe([$items[15]->id, $items[14]->id, ...$items->take(12)->modelKeys()]);

    $categories[0]->update(['is_active' => false]);
    expect($this->get('/urunler?sort=az')->viewData('products')->total())->toBe(14);
    $categories[1]->delete();
    expect($this->get('/urunler')->viewData('products')->total())->toBe(0);
});

test('ürün kartı başlığı gösterir ve açıklamayı ürün detayına bırakır', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create([
        'name' => 'Saha bağlantı kablosu',
        'description' => '<h2>Saha bağlantı kablosu</h2><p>Dış mekân kullanımına uygun.</p>',
    ]);
    $product->update(['category_id' => ($category)->id]);

    $this->get(route('product.index'))->assertOk()
        ->assertSee('aria-label="Ürün kataloğu"', false)
        ->assertDontSee('Dış mekân kullanımına uygun.')
        ->assertSee('>Saha bağlantı kablosu</h3>', false);

    $this->get(route('product.show', $product->slug))->assertOk()->assertSee('Dış mekân kullanımına uygun.');
});
