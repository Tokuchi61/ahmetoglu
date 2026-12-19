<?php

use App\Actions\CopyProduct;
use App\Filament\Pages\ManageSiteSettings;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Settings\ProductSettings;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);
beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('kopya ürünün kodu ve adresi sıfırlanır, belge ve özellikleri bağımsız kalır', function () {
    Storage::fake('product_documents');
    $source = Product::factory()->create(['canonical_url' => 'https://example.org/source']);
    $source->categories()->attach(Category::factory()->create());
    $source->specifications()->create(['name' => 'Boy', 'value' => '5 m', 'sort_order' => 1]);
    $pdf = $source->addMediaFromString("%PDF-1.4\n%%EOF")->usingFileName('test.pdf')->toMediaCollection('documents');
    $this->actingAs(User::factory()->create()->assignRole('Viewer'));
    expect(fn () => app(CopyProduct::class)->handle($source))->toThrow(AuthorizationException::class);
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    Livewire::test(ListProducts::class)->callAction(TestAction::make('copy')->table($source))->assertHasNoErrors();
    $copy = Product::whereKeyNot($source->id)->sole();
    expect($copy->is_active)->toBeFalse()->and($copy->slug)->not->toBe($source->slug)->and($copy->product_code)->toBeNull()->and($copy->canonical_url)->toBeNull()->and($copy->categories)->toHaveCount(1)->and($copy->specifications->sole()->id)->not->toBe($source->specifications->sole()->id)->and($copy->getFirstMedia('documents')->getPath())->not->toBe($pdf->getPath());
    $copy->forceDelete();
    expect(file_exists($pdf->getPath()))->toBeTrue();
});

test('toplu düzenleme ek yetki ister ve seçilen ürünleri sıralar', function () {
    $user = User::factory()->create()->assignRole('Viewer')->givePermissionTo(['products.viewAny', 'products.update']);
    $this->actingAs($user);
    $products = Product::factory(2)->create();
    $action = TestAction::make('sort')->table()->bulk();
    Livewire::test(ListProducts::class)->assertActionHidden($action);
    $user->givePermissionTo('products.bulkUpdate');
    Livewire::test(ListProducts::class)->selectTableRecords($products)->callAction($action, ['start' => 9])->assertHasNoErrors();
    expect(Product::orderBy('id')->pluck('sort_order')->all())->toBe([9, 10]);
});

test('boş dallar gizlenirken üst kategori korunur ve ürün tercihleri uygulanır', function () {
    $settings = app(ProductSettings::class);
    $settings->fill(['show_empty_categories' => false, 'show_code' => false, 'show_attributes' => false, 'show_quote' => false, 'show_share' => false, 'search_enabled' => false, 'per_page' => 24, 'default_sort' => 'az'])->save();
    $empty = Category::factory()->create(['is_active' => true]);
    $root = Category::factory()->create(['is_active' => true]);
    $child = Category::factory()->for($root, 'parent')->create(['is_active' => true]);
    $product = Product::factory()->create();
    $product->categories()->attach($child);
    $product->specifications()->create(['name' => 'Gizlenen özellik', 'value' => '5', 'sort_order' => 1]);
    $this->get(route('product.index', ['q' => 'yok']))->assertOk()->assertViewHas('size', 24)->assertViewHas('sort', 'az')->assertSee($root->name)->assertSee($product->name)->assertDontSee($empty->name)->assertDontSee('name="q"', false);
    $this->get(route('category.show', $empty->slug))->assertNotFound();
    $this->get(route('product.show', $product->slug))->assertOk()->assertDontSee($product->product_code)->assertDontSee('Gizlenen özellik')->assertDontSee('Teklif al')->assertDontSee('Ürünü paylaş');
});

test('galeri açıklaması medya kimliğine bağlı kaydedilir', function () {
    Storage::fake('product_images');
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $product = Product::factory()->create();
    $product->categories()->attach(Category::factory()->create(['is_active' => true]));
    $media = $product->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('gallery');
    Livewire::test(EditProduct::class, ['record' => $product->id])->set('data.gallery_alt.'.$media->uuid, 'Kablo kesiti')->call('save')->assertHasNoFormErrors();
    expect($media->refresh()->getCustomProperty('alt'))->toBe('Kablo kesiti');
    $this->get(route('product.show', $product->slug))->assertOk()->assertSee('alt="Kablo kesiti"', false);
});

test('yeni görselin açıklaması ve PDF yüklenir, sahte belge reddedilir', function () {
    Storage::fake('product_images');
    Storage::fake('product_documents');
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $category = Category::factory()->create();
    $fields = ['name' => 'Kesici', 'categories' => [$category->id]];
    Livewire::test(CreateProduct::class)->fillForm($fields + ['documents' => [UploadedFile::fake()->image('test.jpg')]])->call('create')->assertHasFormErrors(['documents']);
    $page = Livewire::test(CreateProduct::class)->fillForm($fields + ['gallery' => [UploadedFile::fake()->image('a.jpg')], 'documents' => [UploadedFile::fake()->createWithContent('bilgi.pdf', "%PDF-1.4\n%%EOF")]]);
    $key = array_key_first($page->get('data.gallery'));
    $page->set('data.gallery_alt.'.$key, 'Yan görünüm')->call('create')->assertHasNoFormErrors();
    $product = Product::sole();
    expect($product->getFirstMedia('documents')->mime_type)->toBe('application/pdf')->and($product->getFirstMedia('gallery')->getCustomProperty('alt'))->toBe('Yan görünüm');
});

test('ürün ayarları panelden kaydedilir ve izin verilen sayfa boyutlarıyla sınırlıdır', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $page = Livewire::withQueryParams(['group' => 'product'])->test(ManageSiteSettings::class);
    $page->fillForm(['per_page' => 999])->call('save')->assertHasFormErrors(['per_page']);
    $page->fillForm(['per_page' => 48, 'show_code' => false])->call('save')->assertHasNoFormErrors();
    expect(app(ProductSettings::class)->per_page)->toBe(48)->and(app(ProductSettings::class)->show_code)->toBeFalse();
});

test('toplu kategori işlemi son kategoriyi korur ve SEO kontrolü ürünü değiştirmez', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $products = Product::factory(2)->create();
    $category = Category::factory()->create(['is_active' => true]);
    $second = Category::factory()->create(['is_active' => true]);
    $products->first()->categories()->attach($second);
    $run = fn (string $action, array $fields = []) => Livewire::test(ListProducts::class)->selectTableRecords($products)->callAction(TestAction::make($action)->table()->bulk(), $fields);
    $run('attach', ['category' => $category->id])->assertHasNoErrors();
    $run('detach', ['category' => $category->id])->assertHasErrors();
    expect($products->first()->categories()->count())->toBe(2)->and($products->last()->categories()->count())->toBe(1);
    $run('feature')->assertHasNoErrors();
    $run('deactivate')->assertHasNoErrors();
    $run('seo')->assertHasNoErrors()->assertNotified('SEO kontrolü · 2 ürün');
    expect(Product::where('is_featured', true)->where('is_active', false)->count())->toBe(2);
    $run('unfeature')->assertHasNoErrors();
    $run('activate')->assertHasNoErrors();
    expect(Product::where('is_featured', false)->where('is_active', true)->count())->toBe(2);
});
