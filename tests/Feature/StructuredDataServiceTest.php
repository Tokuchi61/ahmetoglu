<?php

use App\Models\Catalog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Reference;
use App\Services\Seo\StructuredDataService;
use App\Settings\ProductSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function listingSchema(string $html): array
{
    expect(preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches))->toBe(1);

    return json_decode($matches[1][0], true, flags: JSON_THROW_ON_ERROR)['@graph'];
}

test('filtrelenen ürün listesinin ikinci sayfası sıralamayı ve kanonik adresi korur', function () {
    config(['app.url' => 'https://magaza.example.test']);
    $category = Category::factory()->create(['is_active' => true]);
    foreach (range(1, 13) as $number) {
        Product::factory()->for($category)->create([
            'name' => sprintf('Kablo %02d', $number), 'is_active' => true,
            'canonical_url' => $number === 1 ? 'https://magaza.example.test/ozel-kablo' : null,
        ]);
    }
    Product::factory()->for($category)->create(['name' => 'Kablo 00', 'is_active' => false]);
    Product::factory()->for($category)->create(['name' => 'Sigorta', 'is_active' => true]);
    $response = $this->get('/urunler?q=Kablo&sort=za&per_page=12&page=2')->assertOk();
    $graph = listingSchema($response->getContent());

    expect($graph[0]['@type'])->toBe('CollectionPage');
    expect($graph[0]['mainEntity'][0]['itemListElement'])->toBe([
        ['@type' => 'ListItem', 'position' => 13, 'name' => 'Kablo 01', 'url' => 'https://magaza.example.test/ozel-kablo'],
    ]);
    expect(array_column($graph, '@type'))->toContain('BreadcrumbList');

    $service = app(StructuredDataService::class);
    DB::enableQueryLog();
    DB::flushQueryLog();
    try {
        $service->graph('product.index', $response->original->getData(), $response->viewData('metadata'));
        expect(DB::getQueryLog())->toBe([]);
    } finally {
        DB::disableQueryLog();
    }
});

test('kategori şeması yalnızca ekrandaki etkin dalları ve onların kanonik adreslerini içerir', function () {
    app(ProductSettings::class)->fill(['show_empty_categories' => true])->save();
    $root = Category::factory()->create(['name' => 'Pano', 'is_active' => true]);
    $child = Category::factory()->for($root, 'parent')->create([
        'name' => 'Alt pano', 'is_active' => true, 'canonical_url' => 'https://magaza.example.test/alt-pano',
    ]);
    $hidden = Category::factory()->for($root, 'parent')->create(['name' => 'Gizli', 'is_active' => false]);
    Category::factory()->for($hidden, 'parent')->create(['name' => 'Gizli alt dal', 'is_active' => true]);
    Product::factory()->for($child, 'category')->create(['is_active' => true, 'name' => 'Pano ürünü', 'canonical_url' => null]);

    $catalog = listingSchema($this->get(route('category.show', $root->slug))->assertOk()->getContent());
    $home = listingSchema($this->get('/')->assertOk()->getContent());

    expect($catalog[0]['mainEntity'][1]['itemListElement'])->toBe([
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Pano', 'url' => route('category.show', $root->slug)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Alt pano', 'url' => 'https://magaza.example.test/alt-pano'],
    ]);
    expect($home[0]['mainEntity'][1]['itemListElement'])->toHaveCount(1);
    expect(array_column($home, '@type'))->toContain('Organization', 'WebSite');
});

test('katalog listesinin ikinci sayfası görünür katalog ayrıntısını gösterir ve boş sayfa liste üretmez', function () {
    Catalog::factory()->count(12)->create(['is_active' => true, 'sort_order' => 1]);
    Catalog::factory()->create(['is_active' => false, 'sort_order' => 0]);
    $last = Catalog::factory()->create(['name' => 'Son katalog', 'is_active' => true, 'sort_order' => 2]);

    $graph = listingSchema($this->get('/kataloglar?page=2')->assertOk()->getContent());
    $empty = listingSchema($this->get('/kataloglar?page=3')->assertOk()->getContent());

    expect($graph[0]['@type'])->toBe('CollectionPage');
    expect($graph[0]['mainEntity']['itemListElement'])->toBe([
        ['@type' => 'ListItem', 'position' => 13, 'name' => 'Son katalog', 'url' => route('catalog.show', $last)],
    ]);
    expect(array_column($graph, '@type'))->toContain('BreadcrumbList');
    expect($empty[0])->not->toHaveKey('mainEntity');
});

test('referans listesi yalnızca web adresi bulunan yayımlanmış firmaları işaretler', function () {
    Reference::factory()->create(['name' => 'Adresi olmayan firma', 'website' => null, 'is_active' => true, 'sort_order' => 1]);
    Reference::factory()->create(['name' => 'Gizli firma', 'is_active' => false, 'sort_order' => 2]);
    Reference::factory()->create(['name' => 'Görünür firma', 'website' => 'https://firma.example.test/', 'is_active' => true, 'sort_order' => 3]);

    $graph = listingSchema($this->get('/referanslar')->assertOk()->getContent());

    expect($graph[0]['mainEntity']['itemListElement'])->toBe([
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Görünür firma', 'url' => 'https://firma.example.test/'],
    ]);
});
