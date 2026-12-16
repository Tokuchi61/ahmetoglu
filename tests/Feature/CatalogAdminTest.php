<?php

use App\Filament\Resources\AttributeDefinitions\Pages\CreateAttributeDefinition;
use App\Filament\Resources\AttributeDefinitions\Pages\ListAttributeDefinitions;
use App\Filament\Resources\AttributeTemplates\Pages\CreateAttributeTemplate;
use App\Filament\Resources\AttributeTemplates\Pages\ListAttributeTemplates;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\AttributeDefinition;
use App\Models\AttributeTemplate;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductAttributeSeeder;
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

test('ürün formu özel ve hazır özellikleri ayrı satırlara kaydeder', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    AttributeDefinition::factory()->create(['name' => 'Renk']);
    $categories = Category::factory()->count(2)->create();
    $other = Product::factory()->create();
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Saha Kablosu', 'product_code' => 'SK-1', 'categories' => $categories->modelKeys(), 'relatedProducts' => [$other->id], 'specifications' => [['name' => 'Renk', 'value' => 'Mavi'], ['name' => 'Boy', 'value' => '2 Metre']]])->assertSee('Renk')->call('create')->assertHasNoFormErrors();
    $product = Product::where('product_code', 'SK-1')->sole();
    expect($product->categories)->toHaveCount(2)->and($product->relatedProducts->sole()->id)->toBe($other->id)->and($product->specifications->pluck('value')->all())->toBe(['Mavi', '2 Metre']);
    $edit = Livewire::test(EditProduct::class, ['record' => $product->id]);
    $edit->set('data.specifications', array_reverse($edit->get('data.specifications'), true))->call('save')->assertHasNoFormErrors();
    expect($product->specifications()->pluck('name')->all())->toBe(['Boy', 'Renk']);
    $template = AttributeTemplate::factory()->create(['specifications' => [['name' => 'Malzeme', 'value' => 'Çelik']]]);
    $page = Livewire::test(EditProduct::class, ['record' => $product->id])->fillForm(['template_id' => $template->id]);
    $action = TestAction::make('applyTemplate')->schemaComponent('template_id');
    $page->mountAction($action)->assertActionMounted($action);
    expect($product->specifications()->count())->toBe(2);
    $page->callMountedAction()->call('save')->assertHasNoFormErrors();
    $template->update(['specifications' => []]);
    expect($product->specifications()->sole()->value)->toBe('Çelik');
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
    [AttributeDefinition::class, ListAttributeDefinitions::class, 'attribute_definitions'],
    [AttributeTemplate::class, ListAttributeTemplates::class, 'attribute_templates'],
]);

test('hazır adlar ürüne otomatik eklenmez', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $this->seed(ProductAttributeSeeder::class);
    $category = Category::factory()->create(['is_active' => true]);
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Priz', 'product_code' => 'P01', 'is_active' => true, 'categories' => [$category->id]])->call('create')->assertHasNoFormErrors();
    $this->assertDatabaseCount('product_attributes', 0);
    $this->get(route('catalog.show', 'priz'))->assertOk()->assertDontSee('Teknik özellikler');
});

test('ürün formu görselleri doğrular ve güvenli dosya adıyla kaydeder', function () {
    $disk = Storage::fake('product_images');
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    $category = Category::factory()->create();
    $page = Livewire::test(CreateProduct::class)->fillForm(['name' => 'Kablo', 'product_code' => 'K-1', 'categories' => [$category->id], 'cover' => UploadedFile::fake()->create('test.pdf', 10, 'application/pdf')]);
    $page->call('create')->assertHasFormErrors(['cover']);
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Kablo', 'product_code' => 'K-1', 'categories' => [$category->id], 'cover' => UploadedFile::fake()->image('kapak.jpg')->size(5121)])->call('create')->assertHasFormErrors(['cover']);
    Livewire::test(CreateProduct::class)->fillForm(['name' => 'Kablo', 'product_code' => 'K-1', 'categories' => [$category->id], 'cover' => UploadedFile::fake()->image('kapak.jpg'), 'gallery' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.jpg')]])->call('create')->assertHasNoFormErrors();
    $product = Product::sole();
    $cover = $product->getFirstMedia('cover');
    expect($cover->file_name)->not->toBe('kapak.jpg')->and($product->getMedia('gallery'))->toHaveCount(2);
    $disk->assertExists($cover->getPathRelativeToRoot());
});

test('şablon ve kategori panelden oluşturulabilir', function () {
    $this->actingAs(User::factory()->create()->assignRole(User::SUPER_ADMIN));
    Livewire::test(CreateCategory::class)->fillForm(['name' => 'Dış Mekan'])->call('create')->assertHasNoFormErrors();
    expect(Category::sole()->slug)->toBe('dis-mekan');
    Livewire::test(CreateAttributeDefinition::class)->fillForm(['name' => 'Boy'])->call('create')->assertHasNoFormErrors();
    Livewire::test(CreateAttributeTemplate::class)->fillForm(['name' => 'Kablo', 'specifications' => [['name' => 'Boy']]])->call('create')->assertHasNoFormErrors();
    expect(AttributeTemplate::sole()->specifications)->toBe([['name' => 'Boy', 'value' => '']]);
});
