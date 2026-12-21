<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Settings\ProductSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('kategori paneli sürekli açık ve etkin alt kategoriler başlangıçta görünürdür', function () {
    app(ProductSettings::class)->fill(['show_empty_categories' => true])->save();
    $root = Category::factory()->create(['is_active' => true]);
    $child = Category::factory()->for($root, 'parent')->create(['name' => 'Görünür alt dal', 'is_active' => true]);
    $grandchild = Category::factory()->for($child, 'parent')->create(['name' => 'Üçüncü seviye kategori', 'is_active' => true]);
    Category::factory()->for($root, 'parent')->create(['name' => 'Pasif alt dal', 'is_active' => false]);

    $response = $this->get(route('product.index'))->assertOk();

    $response->assertSee('href="'.route('category.show', $child->slug).'"', false)
        ->assertSee('href="'.route('category.show', $grandchild->slug).'"', false)
        ->assertSee('alt kategorilerini aç veya kapat')
        ->assertSee('<details open data-category-branch>', false)
        ->assertDontSee('data-categories', false)
        ->assertDontSee('Pasif alt dal');
});

test('üst kategori kapanınca alt dal ve ürün bağlantıları gizlenir', function () {
    $root = Category::factory()->create(['is_active' => true]);
    $child = Category::factory()->for($root, 'parent')->create(['is_active' => true]);
    $leaf = Category::factory()->for($child, 'parent')->create(['is_active' => true]);
    $product = Product::factory()->create(['is_active' => true, 'description' => '<script>bad()</script><p>Açıklama</p>', 'meta_title' => 'Özel başlık']);
    $product->update(['category_id' => ($leaf)->id]);
    $product->update(['specifications' => [['name' => 'Boy', 'value' => '2 Metre']]]);
    $url = route('product.show', $product->slug);
    $this->get($url)->assertOk()->assertSee('2 Metre')->assertSee('Özel başlık')->assertDontSee('bad()');
    $this->get(route('category.show', $root->slug))->assertOk()->assertSee($product->name)->assertSee('Resim yok');
    $this->get('/')->assertOk()->assertSee($root->name)->assertDontSee($product->name);
    expect(fn () => $root->update(['parent_id' => $leaf->id]))->toThrow(ValidationException::class);
    $root->refresh()->update(['is_active' => false]);
    $this->get($url)->assertNotFound();
    $this->get(route('category.show', $leaf->slug))->assertNotFound();
    $this->get('/')->assertDontSee($product->name)->assertDontSee($root->name);
    $this->get(route('product.index'))->assertOk()->assertDontSee($root->name);
    $root->update(['is_active' => true]);
    $child->delete();
    $this->get($url)->assertNotFound();
    $product->update(['category_id' => ($root)->id]);
    $this->get($url)->assertOk()->assertDontSee($leaf->name);
    $child->restore();
    $this->get($url)->assertOk()->assertDontSee($leaf->name);
    $product->update(['category_id' => $leaf->id]);
    $this->get($url)->assertOk()->assertSee($leaf->name);
});
test('ürün işlem sahipleri ve bağımsız özellikleri silme ve geri alma boyunca korunur', function () {
    $author = User::factory()->create();
    $this->actingAs($author);
    $product = Product::factory()->create(['name' => 'Bakır Kablo']);
    $product->update(['specifications' => [['name' => 'Boy', 'value' => '3 Metre']]]);
    $editor = User::factory()->create();
    $this->actingAs($editor);
    $product->update(['name' => 'Yeni ad']);
    $product->delete();
    expect($product->refresh()->created_by)->toBe($author->id)->and($product->updated_by)->toBe($editor->id)->and($product->deleted_by)->toBe($editor->id);
    $copy = Product::factory()->create(['name' => 'Bakır Kablo']);
    expect($copy->slug)->not->toBe($product->slug)->and($copy->specifications)->toBeEmpty();
    $product->restore();
    expect($product->refresh()->deleted_by)->toBeNull()->and($product->specifications[0]['value'])->toBe('3 Metre');
    $product->delete();
    $product->forceDelete();
    $this->assertDatabaseMissing('products', ['id' => $product->id]);
});

test('katalog filtreleri kategori dalını, kodu ve sayfalamayı birlikte uygular', function () {
    $root = Category::factory()->create(['is_active' => true]);
    $child = Category::factory()->for($root, 'parent')->create(['is_active' => true]);
    $other = Category::factory()->create(['is_active' => true]);
    Product::factory()->count(25)->for($child, 'category')->create(['name' => 'Bakır kablo']);
    $target = Product::factory()->for($child, 'category')->create(['name' => 'Adaptör', 'product_code' => 'KABLO-99']);
    Product::factory()->for($other, 'category')->create(['name' => 'Başka kablo']);
    Product::factory()->for($child, 'category')->create(['name' => 'Gizli kablo', 'is_active' => false]);
    $url = route('category.show', $root->slug);
    $this->get($url.'?q=kablo&sort=az&per_page=24')->assertOk()->assertViewHas('products', fn (LengthAwarePaginator $list): bool => $list->total() === 26 && $list->count() === 24 && $list->first()->is($target) && str_contains($list->nextPageUrl(), 'per_page=24'))->assertSee('Filtreleri temizle')->assertSee('Sonraki sayfa')->assertDontSee('26 üründen 1–24 arası gösteriliyor');
    $this->get($url.'?q=kablo&sort=za&per_page=24&page=2')->assertOk()->assertViewHas('products', fn (LengthAwarePaginator $list): bool => $list->count() === 2 && $list->last()->is($target));
    $this->get($url.'?q=KABLO-99')->assertOk()->assertSee('Adaptör')->assertDontSee('Bakır kablo');
    $this->get($url.'?q=%25')->assertOk()->assertSee('Ürün bulunamadı');
    $this->get($url.'?sort=wrong&per_page=10000')->assertOk()->assertViewHas('sort', 'catalog')->assertViewHas('size', 12);
});

test('katalog başlığı filtreleri ve görünür kategori yolunu bir arada gösterir', function () {
    $root = Category::factory()->create(['is_active' => true, 'name' => 'Tesisat']);
    $child = Category::factory()->for($root, 'parent')->create(['is_active' => true, 'name' => 'İletkenler']);
    $product = Product::factory()->for($child, 'category')->create(['name' => 'Bakır tel']);
    $this->get(route('home'))->assertOk()->assertDontSee('data-page-heading', false);
    $this->get(route('category.show', $child->slug))->assertOk()->assertSeeInOrder(['data-page-heading', route('category.show', $root->slug), 'İletkenler', 'role="search"', '</header>', 'Ürünü incele'], false);
    $this->get(route('product.show', $product->slug))->assertOk()->assertSeeInOrder(['data-page-heading', route('category.show', $root->slug), route('category.show', $child->slug), 'Bakır tel', '</header>', 'id="product-info-title"', 'Bakır tel', 'Ürün grubu'], false);
    $this->get(route('contact.show'))->assertOk()->assertSee('data-page-heading', false);
    $this->get(route('contact.show', ['product_id' => $product->id]))->assertOk()->assertSeeInOrder(['data-page-heading', 'İletişim', 'Teklif alın'], false);
});
