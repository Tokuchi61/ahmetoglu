<?php

use App\Models\Catalog;
use App\Services\CatalogService;
use App\Services\CatalogTotalCache;
use App\Services\Seo\SeoService;
use App\Settings\SeoSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);
test('kullanılamayan PDF yayına hazırlanamaz', function () {
    Storage::fake('local');
    $catalog = Catalog::factory()->make(['source' => 'upload', 'upload_path' => 'catalog-pdfs/missing.pdf']);
    expect(fn () => app(CatalogService::class)->validate($catalog))->toThrow(ValidationException::class);
    Storage::disk('local')->put('catalog-pdfs/missing.pdf', 'html');
    expect(fn () => app(CatalogService::class)->validate($catalog))->toThrow(ValidationException::class);
    Storage::disk('local')->put('catalog-pdfs/missing.pdf', "%PDF-1.4\n%%EOF");
    app(CatalogService::class)->validate($catalog);
    expect(app(CatalogService::class)->localPath($catalog))->not->toBeNull();
});
test('yayımlanan katalog ve dizinler site haritasına dahil edilir', function () {
    $settings = app(SeoSettings::class);
    $settings->indexing_enabled = true;
    $settings->sitemap_enabled = true;
    $settings->save();
    $catalog = Catalog::factory()->create(['is_active' => true]);
    $hidden = Catalog::factory()->create(['is_active' => false]);
    $this->get('/sitemap.xml')->assertOk()->assertSee(route('catalog.index'), false)->assertSee(route('reference.index'), false)->assertSee(route('catalog.show', $catalog), false)->assertDontSee(route('catalog.show', $hidden), false);
});

test('tetikleyici sağlıksızken sayaç yerine gerçek toplam kullanılır', function () {
    Cache::put('catalog-trigger-health:'.DB::getDatabaseName(), false, 30);
    expect(app(CatalogTotalCache::class)->remember([], '', fn (): int => 37))->toBe(37);
});

test('katalog SEO başlığı kapak ve dizin tercihleri çıktıya yansır', function () {
    Storage::fake('public');
    Storage::disk('public')->put('catalog-covers/test.png', 'test-image');
    $catalog = Catalog::factory()->create([
        'meta_title' => 'Özel katalog başlığı',
        'meta_description' => 'Katalog açıklaması',
        'cover_path' => 'catalog-covers/test.png',
        'og_image_alt' => 'Teknik katalog kapağı',
        'is_indexable' => false,
    ]);
    $seo = app(SeoService::class)->forView('catalog.show', ['catalog' => $catalog]);
    expect($seo->title)->toContain('Özel katalog başlığı')
        ->and($seo->image)->toContain('/catalog-covers/test.png')
        ->and($seo->alt)->toBe('Teknik katalog kapağı')
        ->and($seo->robots)->toContain('noindex');
    $this->get('/sitemap.xml')->assertDontSee(route('catalog.show', $catalog), false);
});
