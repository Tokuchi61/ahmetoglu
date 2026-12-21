<?php

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('katalog seçili yolu açar ve görünürlük verisini istekte bir kez okur', function () {
    $root = Category::factory()->create(['is_active' => true]);
    $branch = Category::factory()->for($root, 'parent')->create(['is_active' => true]);
    $leaf = Category::factory()->for($branch, 'parent')->create(['is_active' => true]);
    $other = Category::factory()->create(['is_active' => true]);
    $hidden = Category::factory()->for($other, 'parent')->create(['is_active' => true]);
    $product = Product::factory()->create(['is_active' => true]);
    $product->update(['category_id' => $leaf->id]);
    $this->get('/urunler')->assertSee($root->name)->assertSee($branch->name)->assertSee($leaf->name);
    $this->get('/urunler/'.$root->slug)->assertSee($branch->name)->assertSee($leaf->name)->assertViewHas('products', fn ($list): bool => $list->total() === 1);
    foreach (['/urunler/'.$branch->slug, '/urun/'.$product->slug] as $url) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get($url)->assertOk()->assertSee($leaf->name);
        if ($url === '/urunler/'.$branch->slug) {
            $response->assertSee($hidden->name);
        } else {
            $response->assertDontSee($hidden->name);
        }
        DB::disableQueryLog();
        $reads = collect(DB::getQueryLog())->filter(fn (array $q): bool => preg_match('/^select .*`parent_id`.* from `categories`/i', $q['query']) === 1);
        expect($reads)->toHaveCount(1);
    }
    $branch->update(['parent_id' => $other->id]);
    $this->get('/urunler/'.$root->slug)->assertDontSee($product->name);
    $this->get('/urunler/'.$other->slug)->assertSee($product->name);
});

test('ana kategori sayfalaması filtreleri ve seçili yolu korur', function () {
    Category::factory()->count(22)->create(['is_active' => true]);
    $roots = Category::orderBy('name')->get();
    $selected = $roots->last();
    $this->get('/urunler?q=kablo&sort=az')->assertSee('Sonraki kategoriler')->assertSee('category_page=2')->assertDontSee($selected->name);
    $this->get('/urunler?category_page=2&q=kablo&sort=az')->assertSee($selected->name)
        ->assertSee(route('category.show', ['slug' => $selected->slug, 'q' => 'kablo', 'sort' => 'az']));
    $this->get('/urunler/'.$selected->slug)->assertSee('Kategoriler 2 / 2');
});

test('ad değişikliğinde hiyerarşi kilitlenmez ve taşıma döngüyü reddeder', function () {
    $root = Category::factory()->create();
    $child = Category::factory()->for($root, 'parent')->create();
    DB::flushQueryLog();
    DB::enableQueryLog();
    $child->update(['name' => 'Yeni ad']);
    expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->not->toContain('for update');
    expect(fn () => $root->update(['parent_id' => $child->id]))->toThrow(ValidationException::class);
    DB::disableQueryLog();
    expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->toContain('for update');
});

test('ürün detayı ve genel toplam yalnızca görünür bağlantıları kullanır', function () {
    $visible = Category::factory()->count(2)->create(['is_active' => true]);
    $parent = Category::factory()->create(['is_active' => false]);
    $hidden = Category::factory()->for($parent, 'parent')->create(['is_active' => true]);
    $product = Product::factory()->create();
    $product->update(['category_id' => $visible->first()->id]);
    $inactive = Product::factory()->create(['is_active' => false]);
    $inactive->update(['category_id' => $visible->first()->id]);
    $deleted = Product::factory()->create();
    $deleted->update(['category_id' => $visible->first()->id]);
    $deleted->delete();
    $url = route('product.show', $product->slug);
    $this->get(route('product.index'))->assertViewHas('products', fn ($items): bool => $items->total() === 1);
    DB::flushQueryLog();
    DB::enableQueryLog();
    $this->get($url)->assertOk()->assertSee($visible->first()->name)->assertDontSee($hidden->name);
    DB::disableQueryLog();
    $reads = collect(DB::getQueryLog())->pluck('query');
    expect($reads->filter(fn (string $sql): bool => str_contains($sql, 'from `categories`')))->toHaveCount(1);
    expect($reads->filter(fn (string $sql): bool => str_contains($sql, 'category_product')))->toHaveCount(0);
    $product->update(['category_id' => $hidden->id]);
    $this->get($url)->assertNotFound();
    $this->get(route('product.index'))->assertViewHas('products', fn ($items): bool => $items->total() === 0);
    $parent->update(['is_active' => true]);
    $this->get($url)->assertOk();
    $parent->delete();
    $this->get($url)->assertNotFound();
});
