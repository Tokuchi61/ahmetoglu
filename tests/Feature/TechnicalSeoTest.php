<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Services\Seo\TechnicalAuditService;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('site haritası yalnızca herkese açık ve dizine uygun asıl adresleri içerir', function () {
    $this->get('/sitemap.xml')->assertNotFound();
    $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap:')->assertSee('Disallow: /admin');
    app(SeoSettings::class)->fill(['indexing_enabled' => true, 'profiles' => ['contact' => ['is_indexable' => 0]], 'robots_disallow' => "/sayfa/engelli\n/admin"])->save();
    $open = Category::factory()->create(['is_active' => true]);
    $hidden = Category::factory()->create(['is_active' => false]);
    $child = Category::factory()->for($hidden, 'parent')->create(['is_active' => true]);
    $product = Product::factory()->create();
    $other = Product::factory()->create();
    Product::whereKey([$product->id, $other->id])->update(['category_id' => $child->id]);
    $product->update(['category_id' => $open->id]);
    $page = Page::factory()->create(['is_active' => true]);
    foreach ([['is_indexable' => false], ['canonical_url' => 'https://example.org/test'], ['slug' => 'engelli'], ['is_active' => false], ['deleted_at' => now()]] as $data) {
        Page::factory()->create($data + ['is_active' => true]);
    }
    $robots = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('Sitemap: '.route('seo.sitemap'), false)->assertSee('Disallow: /sayfa/engelli');
    expect(substr_count($robots->getContent(), 'Disallow: /admin'))->toBe(1);
    $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
    $map = simplexml_load_string($xml);
    expect($map->getName())->toBe('urlset')->and(array_map('strval', $map->xpath('//*[local-name()="loc"]')))->toEqualCanonicalizing([route('home'), route('catalog.index'), route('reference.index'), route('product.index'), route('category.show', $open->slug), route('product.show', $product->slug), route('page.show', $page->slug)]);
    $this->get('/sitemap-1.xml')->assertNotFound();
    app(SeoSettings::class)->fill(['robots_disallow' => '/'])->save();
    $this->get('/sitemap.xml')->assertNotFound();
    $this->get('/robots.txt')->assertDontSee('Sitemap:');
    app(SeoSettings::class)->fill(['robots_disallow' => null])->save();
    app(GeneralSettings::class)->fill(['maintenance_mode' => true])->save();
    $this->get('/sitemap.xml')->assertNotFound();
    $this->get('/robots.txt')->assertOk()->assertDontSee('Sitemap:');
});

test('site haritası on bin adresi aşınca parçalara ayrılır', function () {
    app(SeoSettings::class)->fill(['indexing_enabled' => true])->save();
    foreach (array_chunk(range(1, 9998), 400) as $numbers) {
        DB::table('pages')->insert(array_map(fn (int $id): array => ['title' => "Test $id", 'slug' => "test-$id", 'content' => 'İçerik', 'is_active' => true], $numbers));
    }
    $this->get('/sitemap.xml')->assertOk()->assertSee('<sitemapindex', false)->assertSee('sitemap-2.xml');
    $first = $this->get('/sitemap-1.xml')->assertOk()->getContent();
    expect(substr_count($first, '<url>'))->toBe(10000);
    $this->get('/sitemap-2.xml')->assertOk()->assertSee('/sayfa/test-9998')->assertDontSee('/sayfa/test-9995');
    $this->get('/sitemap-3.xml')->assertNotFound();
});

test('yapılandırılmış veriler görünür ürün özelliklerini güvenli biçimde aktarır', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['name' => 'Pano </script><script>zarar()</script>']);
    $product->update(['category_id' => ($category)->id]);
    $product->update(['specifications' => [['name' => 'Renk', 'value' => 'Mavi']]]);
    $page = Page::factory()->create(['is_active' => true]);
    foreach (['home' => 'WebSite', 'contact.show' => 'ContactPage', 'page.show' => 'WebPage', 'product.index' => 'CollectionPage', 'category.show' => 'CollectionPage', 'product.show' => 'Product'] as $route => $type) {
        $slug = match ($route) {
            'product.show' => $product->slug,'page.show' => $page->slug,'category.show' => $category->slug,default => []
        };
        $html = $this->get(route($route, $slug))->assertOk()->assertDontSee('<script>zarar()', false)->getContent();
        expect(preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches))->toBe(1);
        $graph = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR)['@graph'];
        $types = array_column($graph, '@type');
        if ($route !== 'home') {
            expect($types)->toContain('BreadcrumbList');
        }
        if ($route === 'product.show') {
            $entity = $graph[0]['mainEntity'];
            expect($entity['name'])->toBe($product->name)->and($entity['@type'])->toBe('Product')->and($entity)->not->toHaveKey('offers')->and($entity['additionalProperty'][0]['value'])->toBe('Mavi');
        } else {
            expect($types)->toContain($type);
        }
    }
    app(SeoSettings::class)->fill(['schema_enabled' => false])->save();
    $this->get('/')->assertDontSee('application/ld+json');
});

test('teknik denetim aynı başlıkları ve tarama engellerini raporlar', function () {
    app(SeoSettings::class)->fill(['indexing_enabled' => true, 'robots_disallow' => '/iletisim'])->save();
    Page::factory()->count(2)->create(['is_active' => true, 'meta_title' => 'Ortak başlık']);
    Page::factory()->create(['is_active' => false, 'meta_title' => 'Ortak başlık']);
    $report = app(TechnicalAuditService::class)->report();
    expect($report['total'])->toBe(7)->and($report['eligible'])->toBe(6)
        ->and($report['issues']['Başlık tekrarı'])->toBe(1)->and($report['issues']['robots.txt engeli'])->toBe(1);
});
