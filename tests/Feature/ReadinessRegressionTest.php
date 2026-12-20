<?php

use App\Jobs\RefreshSeoCache;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Slide;
use App\Services\ManagedFileService;
use App\Services\ProductTotalCache;
use App\Services\Seo\SeoService;
use App\Services\Seo\TechnicalAuditService;
use App\Settings\BrandingSettings;
use App\Settings\ProductSettings;
use App\Settings\SeoSettings;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

uses(DatabaseMigrations::class);

test('admin ve hata yanıtlarında güvenlik başlıkları uygulanır', function () {
    foreach (['/admin/login', '/olmayan-adres'] as $path) {
        $this->get($path)->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "base-uri 'self'; frame-ancestors 'self'; form-action 'self'; object-src 'self'");
    }
    $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

test('eski slug güncel adrese tek adımda yönlenir ve pasif hedef gizlenir', function (string $kind) {
    $category = Category::factory()->create(['is_active' => true, 'slug' => 'ilk-kategori']);
    $record = match ($kind) {
        'category' => $category,
        'product' => Product::factory()->create(['slug' => 'ilk-urun']),
        'page' => Page::factory()->create(['is_active' => true, 'slug' => 'ilk-sayfa']),
    };
    if ($kind === 'product') {
        $record->update(['category_id' => ($category)->id]);
    }
    $old = route($kind.'.show', $record->slug);
    $record->update(['slug' => 'ikinci-adres']);
    $record->update(['slug' => 'son-adres']);
    $this->get($old)->assertStatus(301)->assertRedirect(route($kind.'.show', 'son-adres'));
    $this->head($old)->assertStatus(301);
    $record->update(['is_active' => false]);
    $this->get($old)->assertNotFound();
})->with(['product', 'category', 'page']);

test('önbellek desteği hata verdiğinde gerçek ürün toplamı hesaplanır', function () {
    Cache::shouldReceive('many')->once()->andThrow(new RuntimeException('Geçici önbellek hatası'));
    expect(app(ProductTotalCache::class)->remember([], '', fn (): int => 17))->toBe(17);
});

test('site haritasının tekrarlanan istekleri ürünleri yeniden taramaz', function () {
    app(SeoSettings::class)->fill(['indexing_enabled' => true, 'sitemap_enabled' => true])->save();
    $page = Page::factory()->create(['is_active' => true]);
    $old = route('page.show', $page->slug);
    $this->get('/sitemap.xml')->assertOk()->assertSee($old, false);
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->get('/sitemap.xml')->assertOk();
    $queries = collect(DB::getQueryLog())->pluck('query')->implode(' ');
    DB::disableQueryLog();
    expect($queries)->not->toContain('from '.chr(96).'products'.chr(96))->not->toContain('from '.chr(96).'pages'.chr(96));
    $page->update(['is_active' => false]);
    $this->get('/sitemap.xml')->assertOk()->assertDontSee($old, false);
});

test('teknik SEO isteği tek bir veritabanı işi oluşturur', function () {
    Bus::fake();
    $audit = app(TechnicalAuditService::class);
    expect($audit->preview()['pending'])->toBeTrue();
    $audit->preview();
    Bus::assertDispatched(RefreshSeoCache::class, fn ($job): bool => $job->connection === 'database' && $job->queue === 'seo');
    Bus::assertDispatchedTimes(RefreshSeoCache::class, 1);
});

test('başarısız dosya temizliği loglanır ve sonraki silme denemesi tamamlanır', function () {
    $journal = Storage::fake('local');
    $disk = Storage::fake('public');
    $path = 'site-branding/old.png';
    $disk->put($path, 'test');
    $failing = Mockery::mock($disk);
    $failing->shouldReceive('delete')->once()->with($path)->andReturn(false);
    Storage::set('public', $failing);
    Log::spy();
    app(ManagedFileService::class)->defer('public', $path);

    Log::shouldHaveReceived('warning')->once();
    $disk->assertExists($path);
    expect($journal->files('media-lifecycle'))->toHaveCount(1);
    Storage::set('public', $disk);
    $this->artisan('catalog:media-reconcile')->assertSuccessful();
    $disk->assertMissing($path);
    expect($journal->files('media-lifecycle'))->toBe([]);
    expect(Schema::hasTable('content_file_cleanups'))->toBeFalse();
});

test('kurumsal dosya başka ayarda kullanılıyorsa korunur', function () {
    Storage::fake('public');
    Storage::disk('public')->put('site-branding/shared.png', 'test');
    $settings = app(BrandingSettings::class);
    $settings->fill(['site_logo' => 'site-branding/shared.png', 'footer_logo' => 'site-branding/shared.png'])->save();
    $before = $settings->toArray();
    $settings->site_logo = null;
    $settings->save();
    $files = app(ManagedFileService::class);
    $files->changedSettings($before, $settings->toArray());
    Storage::disk('public')->assertExists('site-branding/shared.png');
    $before = $settings->toArray();
    $settings->footer_logo = null;
    $settings->save();
    $files->changedSettings($before, $settings->toArray());
    Storage::disk('public')->assertMissing('site-branding/shared.png');
    foreach (['site-branding/../x', 'site-branding/a/b', 'site-branding/a\\b', 'pdf/user.pdf'] as $path) {
        $files->defer('public', $path);
    }
    expect(Schema::hasTable('content_file_cleanups'))->toBeFalse();
});

test('geri alınan işlem dosyayı korur başarılı işlem dosyayı sonradan siler', function () {
    Storage::fake('public');
    Storage::disk('public')->put('site-branding/unused.png', 'test');
    $files = app(ManagedFileService::class);
    DB::beginTransaction();
    $files->defer('public', 'site-branding/unused.png');
    Storage::disk('public')->assertExists('site-branding/unused.png');
    DB::rollBack();
    Storage::disk('public')->assertExists('site-branding/unused.png');

    DB::transaction(function () use ($files): void {
        $files->defer('public', 'site-branding/unused.png');
        Storage::disk('public')->assertExists('site-branding/unused.png');
    });

    Storage::disk('public')->assertMissing('site-branding/unused.png');
});

test('derin sayfalama beklenen ürün sırasını korur', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $rows = [];
    foreach (range(1, 1220) as $index) {
        $rows[] = ['uuid' => (string) Str::uuid(), 'category_id' => $category->id, 'name' => 'Ürün '.$index, 'slug' => 'derin-'.$index, 'sort_order' => $index, 'is_active' => true];
    }
    DB::table('products')->insert($rows);
    $response = $this->get('/urunler?page=101')->assertOk();
    expect($response->viewData('products')->pluck('slug')->all())->toBe(array_map(fn ($index) => 'derin-'.$index, range(1201, 1212)));
});

test('yeni katalog kapağı kaydetmeden önce paylaşım önizlemesinde gösterilir', function () {
    Storage::fake('local');
    config(['livewire.temporary_file_upload.directory' => 'livewire-tmp']);
    $image = UploadedFile::fake()->image('kapak.png');
    Storage::disk('local')->put('livewire-tmp/kapak.png', $image->getContent());
    $file = new TemporaryUploadedFile('kapak.png', 'local');
    $seo = app(SeoService::class)->resolve('page', [
        'title' => 'Yeni katalog', 'canonical_url' => route('catalog.index'),
        'catalog_preview' => true, 'cover_path' => [$file],
    ]);
    expect($seo->imageSource)->toBe('Katalog kapak görseli')
        ->and($seo->image)->toContain('kapak.png');
});

test('ana sayfa slaytları sınırlıdır ve kategori ağacı bir kez yüklenir', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create();
    $product->update(['category_id' => ($category)->id]);
    app(ProductSettings::class)->fill(['show_empty_categories' => false])->save();
    Slide::factory()->count(12)->sequence(fn ($sequence): array => ['sort_order' => $sequence->index, 'is_active' => true])->create();
    DB::enableQueryLog();
    DB::flushQueryLog();
    $response = $this->get('/')->assertOk();
    $queries = collect(DB::getQueryLog())->pluck('query');
    DB::disableQueryLog();
    expect($response->viewData('slides'))->toHaveCount(10);
    expect($queries->filter(fn (string $sql): bool => str_contains($sql, chr(96).'parent_id'.chr(96)) && str_contains($sql, 'from '.chr(96).'categories'.chr(96)) && ! str_contains($sql, 'exists')))->toHaveCount(2);
    expect($queries->filter(fn (string $sql): bool => str_contains($sql, 'distinct '.chr(96).'category_id'.chr(96))))->toHaveCount(1);
});
