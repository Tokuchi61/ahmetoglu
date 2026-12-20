<?php

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);
beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('kategori filtresi arama ile çalışır ve sıfırlanınca tüm ürünleri gösterir', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $categories = Category::factory()->count(2)->create();
    $first = Product::factory()->create(['category_id' => $categories[0]->id]);
    $second = Product::factory()->create(['category_id' => $categories[1]->id]);
    $component = Livewire::test(ListProducts::class);
    $field = $component->instance()->getTableFiltersForm()->getComponentByStatePath('category.value');
    expect($field->getSearchResults($categories[0]->name))->toHaveKey($categories[0]->id);
    $component->filterTable('category', $categories[0]->id)
        ->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second])
        ->resetTableFilters()->assertCanSeeTableRecords([$first, $second]);
});

test('ürün formu tek kategoriyi ve sıralı JSON özelliklerini kaydeder', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $categories = Category::factory()->count(2)->create();
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Saha Kablosu', 'product_code' => 'SK-1', 'category_id' => $categories->first()->id, 'specifications' => [['name' => 'Renk', 'value' => 'Mavi'], ['name' => 'Boy', 'value' => '2 Metre']]])->assertFormFieldDoesNotExist('template_id')->call('create')->assertHasNoFormErrors();
    $product = Product::where('product_code', 'SK-1')->sole();
    expect($product->category_id)->toBe($categories->first()->id)->and(array_column($product->specifications, 'value'))->toBe(['Mavi', '2 Metre']);
    $edit = Livewire::test(EditProduct::class, ['record' => $product->id]);
    $edit->set('data.specifications', array_reverse($edit->get('data.specifications'), true))->call('save')->assertHasNoFormErrors();
    expect(array_column($product->fresh()->specifications, 'name'))->toBe(['Boy', 'Renk']);
    $edit = Livewire::test(EditProduct::class, ['record' => $product->id]);
    $edit->set('data.specifications', array_slice($edit->get('data.specifications'), 0, 1, true))->call('save')->assertHasNoFormErrors();
    expect($product->fresh()->specifications[0]['value'])->toBe('2 Metre');
});

test('katalog listelerinde filtre ve çöp kutusu izinleri korunur', function (string $model, string $list, string $prefix) {
    $user = User::factory()->create()->assignRole('Viewer');
    $this->actingAs($user);
    $first = $model::factory()->create(['is_active' => true, 'sort_order' => 2]);
    $second = $model::factory()->create(['is_active' => false, 'sort_order' => 1]);
    foreach (['viewAny', 'create', 'view', 'update', 'delete', 'restore', 'forceDelete'] as $ability) {
        expect($user->can($ability, $first))->toBeFalse();
    }
    $user->givePermissionTo($prefix.'.viewAny');
    Livewire::test($list)->assertCanSeeTableRecords([$second, $first], inOrder: true)->assertTableActionHidden('delete', $first)->filterTable('is_active', true)->assertCanNotSeeTableRecords([$second]);
    Livewire::test($list)->assertCanNotSeeTableRecords([$second])->resetTableFilters()->assertCanSeeTableRecords([$second]);
    $user->givePermissionTo($prefix.'.delete');
    Livewire::test($list)->callAction(TestAction::make('delete')->table($first));
    expect($first->refresh()->trashed())->toBeTrue();
    Livewire::test($list)->filterTable('trashed', false)->assertTableActionHidden('restore', $first)->assertTableActionHidden('forceDelete', $first);
    $user->givePermissionTo([$prefix.'.restore', $prefix.'.forceDelete']);
    Livewire::test($list)->filterTable('trashed', false)->callAction(TestAction::make('restore')->table($first));
    expect($first->refresh()->trashed())->toBeFalse()->and($user->can('forceDelete', $first))->toBeFalse();
    $first->delete();
    Livewire::test($list)->filterTable('trashed', false)->callAction(TestAction::make('forceDelete')->table($first));
    $this->assertModelMissing($first);
})->with([
    [Product::class, ListProducts::class, 'products'],
    [Category::class, ListCategories::class, 'categories'],
]);

test('ürün özellik olmadan kaydedilebilir', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $category = Category::factory()->create(['is_active' => true]);
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Priz', 'product_code' => 'P01', 'is_active' => true, 'category_id' => $category->id])->call('create')->assertHasNoFormErrors();
    expect(Product::where('product_code', 'P01')->sole()->specifications)->toBeEmpty();
    $this->get(route('product.show', 'priz'))->assertOk()->assertDontSee('Teknik özellikler');
});

test('ürün formu görselleri doğrular ve güvenli dosya adıyla kaydeder', function () {
    $disk = Storage::fake('product_images');
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $category = Category::factory()->create();
    $page = Livewire::test(CreateProduct::class)->fillForm(['name' => 'Kablo', 'product_code' => 'K-1', 'category_id' => $category->id, 'gallery' => [UploadedFile::fake()->create('test.pdf', 10, 'application/pdf')]]);
    $page->call('create')->assertHasFormErrors(['gallery']);
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Kablo', 'product_code' => 'K-1', 'category_id' => $category->id, 'gallery' => [UploadedFile::fake()->image('kapak.jpg')->size(5121)]])->call('create')->assertHasFormErrors(['gallery']);
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Kablo', 'product_code' => 'K-1', 'category_id' => $category->id, 'specifications' => [['name' => 'Boy', 'value' => '2 metre'], ['name' => 'Renk', 'value' => 'Mavi']], 'gallery' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.jpg')]])->call('create')->assertHasNoFormErrors();
    $product = Product::sole();
    expect($product->specifications)->toHaveCount(2);
    $cover = $product->getFirstMedia('gallery');
    expect($cover->file_name)->not->toBe('a.png')->and($product->getMedia('gallery'))->toHaveCount(2);
    $disk->assertExists($cover->getPathRelativeToRoot());
    $second = $product->getMedia('gallery')->last();
    $edit = Livewire::test(EditProduct::class, ['record' => $product->id])->assertFormFieldDoesNotExist('cover');
    $edit->set('data.gallery', array_reverse($edit->get('data.gallery'), true))->call('save')->assertHasNoFormErrors();
    expect($product->fresh()->coverUrl())->toBe($second->getUrl('detail'));
    $category->update(['is_active' => true]);
    $this->get(route('product.index'))->assertOk()->assertSee($second->getUrl('thumb'), false);
    $this->get(route('product.show', $product->slug))->assertOk()->assertSee($second->getUrl('detail'), false)->assertSeeInOrder([$second->getUrl('thumb'), $cover->getUrl('thumb')], false)->assertSeeInOrder(['Önceki görsel', 'Sonraki görsel', 'data-viewer', 'Kapat', 'Önceki büyük görsel', 'data-viewer-thumbs', 'Sonraki büyük görsel'], false);
    $edit = Livewire::test(EditProduct::class, ['record' => $product->id]);
    $edit->set('data.gallery.new', UploadedFile::fake()->image('yeni.jpg'));
    $key = $edit->instance()->form->getComponentByStatePath('gallery')->getKey();
    $edit->call('callSchemaComponentMethod', $key, 'reorderUploadedFiles', [['new', $second->uuid, $cover->uuid]]);
    $edit->call('save')->assertHasNoFormErrors();
    expect($product->fresh()->getFirstMedia('gallery')->name)->toBe('yeni');
});

test('kategori panelden oluşturulabilir', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    Livewire::test(CreateCategory::class)->assertSeeInOrder(['Genel bilgiler', 'SEO ve Paylaşım'])->fillForm(['name' => 'Dış Mekan'])->call('create')->assertHasNoFormErrors();
    expect(Category::sole()->slug)->toBe('dis-mekan');
});

test('yeni ürün kodsuz ve aktif oluşturulur, adı değişince otomatik bağlantı güncellenir', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $category = Category::factory()->create(['is_active' => true]);
    Livewire::test(CreateProduct::class)
        ->assertFormSet(['is_active' => true])
        ->set('data.name', 'Bakır Kablo')->assertSet('data.slug', 'bakir-kablo')
        ->set('data.name', 'Bakır Tel')->assertSet('data.slug', 'bakir-tel')
        ->fillForm(['category_id' => $category->id, 'description' => '<p>İlk <strong>satır</strong></p><p>Bakır &amp; çelik</p>'])
        ->call('create')->assertHasNoFormErrors();
    $product = Product::sole();
    expect($product->product_code)->toBeNull()->and($product->is_active)->toBeTrue()
        ->and($product->short_description)->toBe('İlk satır Bakır & çelik');
    $this->get(route('product.show', $product->slug))->assertOk()->assertDontSee('Ürün kodu ·');
    $this->get(route('product.index'))->assertOk()->assertDontSee('İlk satır Bakır & çelik');
    Livewire::test(EditProduct::class, ['record' => $product->id])
        ->assertFormSet(['short_description' => null])
        ->fillForm(['name' => 'Yeni ad', 'description' => '<p>Yeni içerik</p>'])->call('save')->assertHasNoFormErrors();
    expect($product->refresh()->slug)->toBe('bakir-tel')->and($product->short_description)->toBe('Yeni içerik');
});

test('elle girilen bağlantı ve özet korunur, birden fazla ürün kodsuz kaydedilebilir', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $category = Category::factory()->create();
    Product::factory()->create(['name' => 'Kablo', 'product_code' => null]);
    Livewire::test(CreateProduct::class)
        ->set('data.name', 'Kablo')->assertSet('data.slug', 'kablo-1')
        ->set('data.slug', 'ozel-baglanti')->set('data.name', 'Yeni kablo')->assertSet('data.slug', 'ozel-baglanti')
        ->fillForm(['category_id' => $category->id, 'is_active' => false, 'product_code' => '', 'short_description' => 'Özel özet', 'description' => '<p>Uzun içerik</p>'])
        ->call('create')->assertHasNoFormErrors();
    expect(Product::whereNull('product_code')->count())->toBe(2);
    $product = Product::whereSlug('ozel-baglanti')->sole();
    expect($product->is_active)->toBeFalse()->and($product->short_description)->toBe('Özel özet');
});

test('girilmiş ürün kodu benzersiz kalır', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    Product::factory()->create(['product_code' => 'ABC']);
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Yeni', 'category_id' => Category::factory()->create()->id, 'product_code' => 'ABC'])
        ->call('create')->assertHasFormErrors(['product_code' => 'unique']);
});

test('özellik kaydı başarısız olursa ürün ve kategori bağlantısı geri alınır', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $category = Category::factory()->create();
    Product::created(function (Product $product): void {
        throw new RuntimeException('Özellik kaydı kesildi.');
    });

    $form = Livewire::test(CreateProduct::class)->fillForm([
        'name' => 'Geri alınan ürün',
        'category_id' => $category->id,
        'specifications' => [['name' => 'Boy', 'value' => '10 cm']],
    ]);
    expect(fn () => $form->call('create'))->toThrow(RuntimeException::class, 'Özellik kaydı kesildi.');
    $this->assertDatabaseMissing('products', ['name' => 'Geri alınan ürün']);
    expect(Product::where('category_id', $category->id)->count())->toBe(0);
});
