<?php

use App\Models\Catalog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Reference;
use App\Services\Seo\StructuredDataService;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\ProductSettings;
use App\Settings\SocialMediaSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function listingSchema(string $html): array
{
    expect(preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches))->toBe(1);

    return json_decode($matches[1][0], true, flags: JSON_THROW_ON_ERROR)['@graph'];
}

test('kuruluş bilgileri geçerli ayarlardan gelir ve ana sayfa ile iletişim aynı kimliği kullanır', function () {
    config(['app.url' => 'https://firma.example.test']);
    app(GeneralSettings::class)->fill([
        'site_name' => 'Firma Elektrik',
        'company_legal_name' => 'Firma Elektrik Ltd.',
        'company_description' => '<p>Elektrik malzemeleri tedariki.</p>',
    ])->save();
    app(BrandingSettings::class)->fill(['site_logo' => 'site-branding/logo.png'])->save();
    app(ContactSettings::class)->fill([
        'phone' => '+90 (212) 555-12-34', 'alternative_phone' => '+902125551234',
        'email' => ' bilgi@firma.example.test ', 'address' => ' Örnek Mahallesi 12 ',
    ])->save();
    app(SocialMediaSettings::class)->fill([
        'facebook_active' => true, 'facebook_url' => 'https://www.facebook.com/firma',
        'instagram_active' => true, 'instagram_url' => 'https://www.instagram.com/firma',
        'youtube_active' => true, 'youtube_url' => 'https://www.facebook.com/firma/',
        'x_active' => false, 'x_url' => 'https://x.com/firma',
    ])->save();

    $homeGraph = listingSchema($this->get('http://www.firma.example.test/')->assertOk()->getContent());
    $contactGraph = listingSchema($this->get('http://firma.example.test/iletisim')->assertOk()->getContent());
    $organizationId = 'https://firma.example.test/#organization';
    $homeOrg = array_values(array_filter($homeGraph, fn (array $node): bool => $node['@type'] === 'Organization'));
    $contactOrg = array_values(array_filter($contactGraph, fn (array $node): bool => $node['@type'] === 'Organization'));

    expect($homeOrg)->toHaveCount(1);
    expect($contactOrg)->toHaveCount(1);
    expect($homeOrg[0])->toMatchArray([
        '@id' => $organizationId, 'url' => 'https://firma.example.test/',
        'name' => 'Firma Elektrik', 'legalName' => 'Firma Elektrik Ltd.',
        'description' => 'Elektrik malzemeleri tedariki.',
        'telephone' => '+902125551234', 'email' => 'bilgi@firma.example.test',
        'sameAs' => ['https://www.facebook.com/firma', 'https://www.instagram.com/firma'],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Örnek Mahallesi 12'],
        'contactPoint' => [['@type' => 'ContactPoint', 'telephone' => '+902125551234', 'email' => 'bilgi@firma.example.test']],
    ]);
    expect($homeOrg[0]['logo'])->toMatch('~^https?://.+/storage/site-branding/logo\.png$~');
    expect($contactOrg[0]['@id'])->toBe($organizationId);
    expect($homeGraph[0]['about'])->toBe(['@id' => $organizationId]);
    expect(collect($homeGraph)->firstWhere('@type', 'WebSite')['publisher'])->toBe(['@id' => $organizationId]);
});

test('boş ve geçersiz ayarlar kuruluş şemasına eklenmez', function () {
    app(GeneralSettings::class)->fill(['company_description' => '<p>&nbsp;</p>', 'company_legal_name' => ' '])->save();
    app(BrandingSettings::class)->fill(['site_logo' => null])->save();
    app(ContactSettings::class)->fill([
        'phone' => '(12)', 'alternative_phone' => null, 'email' => 'gecersiz', 'address' => ' ',
    ])->save();
    app(SocialMediaSettings::class)->fill([
        'instagram_active' => true, 'instagram_url' => 'javascript:alert(1)',
        'facebook_active' => true, 'facebook_url' => 'https://user:pass@facebook.com/firma',
    ])->save();

    $graph = listingSchema($this->get('/')->assertOk()->getContent());
    $organization = collect($graph)->firstWhere('@type', 'Organization');

    expect(array_keys($organization))->toBe(['@type', '@id', 'url', 'name']);
});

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
    expect($home[0]['mainEntity']['name'])->toBe('Kategoriler');
    expect($home[0]['mainEntity']['itemListElement'])->toHaveCount(1);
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
