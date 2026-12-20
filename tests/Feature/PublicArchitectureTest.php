<?php

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ziyaretçi adresleri alanın kendi görünümünü açar', function () {
    $root = Category::factory()->create(['is_active' => true]);
    $child = Category::factory()->for($root, 'parent')->create(['is_active' => true]);
    $product = Product::factory()->create();
    $product->update(['category_id' => ($child)->id]);
    $page = Page::factory()->create(['is_active' => true]);

    $this->get('/')->assertOk()->assertViewIs('home.index');
    $this->get('/urunler')->assertOk()->assertViewIs('product.index')->assertSee($product->name);
    $this->get('/urunler/'.$root->slug)->assertOk()->assertViewIs('category.show')->assertSee($child->name)->assertSee($product->name);
    $this->get('/urun/'.$product->slug)->assertOk()->assertViewIs('product.show')->assertSee(route('category.show', $child->slug));
    $this->get('/sayfa/'.$page->slug)->assertOk()->assertViewIs('page.show');
    $this->get('/iletisim')->assertOk()->assertViewIs('contact.index')->assertViewHas('formToken');
});

test('geçersiz liste parametreleri yönlendirme olmadan varsayılana döner', function () {
    $category = Category::factory()->create(['is_active' => true]);
    foreach (['/urunler', '/urunler/'.$category->slug] as $url) {
        $this->get($url.'?q[]=x&per_page=99&sort[]=az&category_page=-1')->assertOk()
            ->assertViewHas('sort', 'catalog')->assertViewHas('size', 12)->assertViewHas('search', '');
    }
});

test('ürün ve kategori servisleri yalnızca yayındaki sonuçları paylaşır', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create();
    $product->update(['category_id' => ($category)->id]);
    $filters = ['q' => '', 'per_page' => 12, 'sort' => 'catalog', 'category_page' => 0];
    $products = app(ProductService::class);
    $categories = app(CategoryService::class);
    expect($categories->getDetail($category->slug, $filters)['products']->sole()->id)->toBe($product->id);
    $category->update(['is_active' => false]);
    expect($products->getListing($filters)['products']->total())->toBe(0);
    $this->get('/urun/'.$product->slug)->assertNotFound();
    $this->get('/urunler/'.$category->slug)->assertNotFound();
});
