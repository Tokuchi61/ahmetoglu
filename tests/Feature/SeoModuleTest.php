<?php

use App\Filament\Pages\ManageSiteSettings;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Services\Seo\SeoAnalysisService;
use App\Services\Seo\SeoService;
use App\Settings\ProductSettings;
use App\Settings\SeoSettings;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('kategori başlık şablonu ve robots bilgisi genel kısıtları korur', function () {
    $settings = app(SeoSettings::class);
    $settings->fill(['templates' => ['category' => '{category_name} {separator} Katalog'], 'indexing_enabled' => true, 'title_suffix' => '| Katalog'])->save();
    $category = Category::factory()->create(['name' => 'Prizler', 'is_active' => true, 'is_followable' => false, 'canonical_url' => 'javascript:alert(1)', 'og_title' => 'Özel paylaşım', 'custom_social' => true]);
    $url = route('category.show', $category->slug);
    $this->get($url)->assertOk()->assertSee('<title>Prizler | Katalog</title>', false)->assertSee('property="og:title" content="Özel paylaşım"', false)->assertSee('rel="canonical" href="'.$url.'"', false)->assertHeader('X-Robots-Tag', 'index, nofollow');
    $settings->indexing_enabled = false;
    $settings->save();
    $this->get($url)->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('name="robots" content="noindex, nofollow"', false);
});

test('ürün kanonik adresi yapılandırılmış site adresini ve özel adresi kullanır', function () {
    config(['app.url' => 'https://magaza.example.test/']);
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->for($category)->create(['is_active' => true, 'canonical_url' => null]);
    $path = route('product.show', $product->slug, false);

    $this->get('http://yerel.example.test'.$path)
        ->assertOk()
        ->assertSee('rel="canonical" href="https://magaza.example.test'.$path.'"', false);

    $product->update(['canonical_url' => 'https://diger.example.test/ozel-urun']);

    $this->get('http://yerel.example.test'.$path)
        ->assertOk()
        ->assertSee('rel="canonical" href="https://diger.example.test/ozel-urun"', false);
});

test('ürün taslağı ve yayımlanan paylaşım aynı özel görseli ve metni kullanır', function () {
    Storage::fake('product_images');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $product = Product::factory()->create(['description' => '<p>Yalıtımlı kablo</p>']);
    $product->update(['category_id' => (Category::factory()->create(['is_active' => true]))->id]);
    $edit = Livewire::test(EditProduct::class, ['record' => $product->id])->assertSee('Google · Mobil')->assertSee('WhatsApp');
    $edit->fillForm(['meta_title' => 'Kablo taslağı', 'custom_social' => true, 'og_title' => 'Paylaşım denemesi', 'social_image' => [UploadedFile::fake()->image('kablo.png')]])->assertSee('Kablo taslağı')->assertSee('Özel paylaşım görseli');
    expect($product->fresh()->meta_title)->toBeNull();
    $edit->call('save')->assertHasNoFormErrors();
    $image = $product->fresh()->getFirstMediaUrl('social_image');
    expect($image)->not->toBeEmpty();
    $this->get(route('product.show', $product->slug))->assertOk()->assertSee('property="og:image" content="'.url($image).'"', false)->assertSee('name="twitter:title" content="Paylaşım denemesi"', false)->assertSee('name="description" content="Yalıtımlı kablo"', false);
});

test('sabit sayfa profilleri bağımsız kaydedilir ve geçersiz şablonlar reddedilir', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $form = Livewire::test(ManageSiteSettings::class)->set('activeGroup', 'seo');
    $form->set('data.seo.templates.product', '{{ php }}')->call('save')->assertHasErrors(['data.seo.templates.product']);
    $form->set('data.seo.templates.product', '{product_name}')->set('data.seo.profiles.catalog.meta_title', 'Katalog özel')->set('data.seo.profiles.contact.canonical_url', 'javascript:alert(1)')->call('save')->assertHasErrors(['data.seo.profiles.contact.canonical_url']);
    $form->set('data.seo.profiles.contact.canonical_url', 'https://example.org/bize-ulasin')->call('save')->assertHasNoFormErrors();
    $this->get(route('product.index'))->assertSee('<title>Katalog özel</title>', false);
    $this->get(route('contact.show'))->assertSee('rel="canonical" href="https://example.org/bize-ulasin"', false)->assertDontSee('Katalog özel');
});

test('odak kelimesi isteğe bağlıdır ve etiketlere aktarılmaz', function () {
    $data = ['name' => 'Mavi kablo', 'description' => str_repeat('Kablo ', 26)];
    $seo = app(SeoService::class)->resolve('product', $data);
    $analysis = app(SeoAnalysisService::class);
    $score = $analysis->analyze($seo, $data)['score'];
    expect($analysis->analyze($seo, $data + ['focus_keyword' => 'MAVİ'])['score'])->toBeGreaterThan($score)
        ->and($analysis->analyze($seo, $data + ['focus_keyword' => 'priz'])['score'])->toBeLessThan($score);
});

test('sayfa içeriği düz metne çevrilir ve sosyal alanlar HTML olarak çalışmaz', function () {
    $page = Page::factory()->create(['is_active' => true, 'content' => '<p>Montaj <strong>bilgileri</strong></p>', 'custom_social' => true, 'og_title' => '"><script>alert(1)</script>', 'focus_keyword' => 'gizli-odak']);
    $this->get(route('page.show', $page->slug))->assertOk()
        ->assertSee('name="description" content="Montaj bilgileri"', false)
        ->assertSee(e($page->og_title), false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('gizli-odak');
});

test('ürün şablonu görünür kategoriyi ve paylaşım görseli ilk galeri kaydını seçer', function () {
    Storage::fake('product_images');
    app(SeoSettings::class)->fill(['templates' => ['product' => '{product_name} {product_code} {separator} {category_name}']])->save();
    $product = Product::factory()->create(['name' => 'Pano', 'product_code' => 'P-01']);
    $product->update(['category_id' => (Category::factory()->create(['is_active' => false]))->id]);
    $product->update(['category_id' => (Category::factory()->create(['is_active' => true, 'name' => 'Dağıtım']))->id]);
    $first = $product->addMedia(UploadedFile::fake()->image('kapak.png'))->toMediaCollection('gallery');
    $second = $product->addMedia(UploadedFile::fake()->image('diger.png'))->toMediaCollection('gallery');
    $url = route('product.show', $product->slug);
    $this->get($url)->assertSee('<title>Pano P-01 | Dağıtım</title>', false)->assertSee('property="og:image" content="'.url($first->getAvailableUrl(['detail'])).'"', false);
    $second->update(['order_column' => 0]);
    $this->get($url)->assertSee('property="og:image" content="'.url($second->getAvailableUrl(['detail'])).'"', false);
});

test('sabit sayfa görseli kendi profilinde kalır ve dosya yolu değiştirilemez', function () {
    Storage::fake('public');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $form = Livewire::test(ManageSiteSettings::class)->set('activeGroup', 'seo');
    $form->set('data.seo.profiles.home.social_image', [UploadedFile::fake()->image('sosyal.jpg')])
        ->set('data.seo.profiles.home.custom_social', true)->set('data.seo.profiles.home.og_title', 'Ana sayfa paylaşımı')
        ->call('save')->assertHasNoFormErrors();
    $file = (new SeoSettings)->profiles['home']['social_image'];
    Storage::disk('public')->assertExists($file);
    $this->get(route('home'))->assertSee($file, false)->assertSee('Ana sayfa paylaşımı');
    $this->get(route('contact.show'))->assertDontSee($file, false);
    Livewire::test(ManageSiteSettings::class)->set('activeGroup', 'seo')
        ->set('data.seo.profiles.contact.social_image', [$file])->call('save')->assertHasErrors(['data.seo.profiles.contact.social_image']);
});

test('kayıt özelindeki takip tercihi korunur ve paylaşım metinleri kapatılabilir', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    app(SeoSettings::class)->fill(['indexing_enabled' => true, 'title_suffix' => '| Firma'])->save();
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['name' => 'Lamba', 'is_followable' => false, 'use_title_suffix' => false, 'custom_social' => true, 'og_title' => 'Kampanya']);
    $product->update(['category_id' => ($category)->id]);
    Livewire::test(EditProduct::class, ['record' => $product->id])->set('data.custom_social', false)->call('save')->assertHasNoFormErrors();
    expect($product->fresh()->og_title)->toBe('Kampanya');
    $this->get(route('product.show', $product->slug))->assertHeader('X-Robots-Tag', 'index, nofollow')->assertSee('<title>Lamba</title>', false)->assertDontSee('Kampanya');
});

test('benzer ürün kartları yalnızca aynı kategorideki görünür ürünlerden oluşur', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create();
    $related = Product::factory()->create(['name' => 'Açık bağlantı']);
    $inactive = Product::factory()->create(['is_active' => false]);
    $unlisted = Product::factory()->for(Category::factory()->create(['is_active' => true]), 'category')->create();
    Product::whereKey([$product->id, $related->id, $inactive->id])->update(['category_id' => $category->id]);
    $this->get(route('product.show', $product->slug))->assertOk()
        ->assertSee('Açık bağlantı')->assertDontSee($inactive->name)->assertDontSee($unlisted->name)
        ->assertViewHas('products', fn ($products): bool => $products->modelKeys() === [$related->id]);
    app(ProductSettings::class)->fill(['show_related' => false])->save();
    $this->get(route('product.show', $product->slug))->assertOk()->assertDontSee('Açık bağlantı');
});
