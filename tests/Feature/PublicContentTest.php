<?php

use App\Filament\Resources\Catalogs\Pages\CreateCatalog;
use App\Filament\Resources\Catalogs\Pages\ListCatalogs;
use App\Filament\Resources\References\Pages\CreateReference;
use App\Filament\Resources\References\Pages\EditReference;
use App\Filament\Resources\References\Pages\ListReferences;
use App\Models\Catalog;
use App\Models\Permission;
use App\Models\Reference;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('yayındaki PDF görüntülenir, indirme sınırı ve pasif kayıt denetimi uygulanır', function () {
    Storage::fake('public');
    Storage::fake('local');
    Storage::disk('public')->put('pdf/kitap.pdf', "%PDF-1.4\n%%EOF");
    $pdf = Catalog::create(['name' => 'Elektrik kataloğu', 'source' => 'folder', 'folder_path' => 'pdf/kitap.pdf', 'is_active' => true]);
    $this->get(route('catalog.index'))->assertOk()->assertSee($pdf->name)->assertSee('Resim yok');
    $this->get(route('catalog.show', $pdf))->assertOk()->assertSeeInOrder(['data-page-heading', 'Tam ekran', 'Yazdır', 'İndir', 'data-catalog-viewer'], false)->assertSee('elektrik-katalogu.pdf#page=1&amp;view=Fit', false);
    $this->get(route('catalog.file', [$pdf, 'view', $pdf->pdfFilename()]))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'inline; filename=elektrik-katalogu.pdf');
    for ($i = 0; $i < 8; $i++) {
        $this->get(route('catalog.file', [$pdf, 'download']))->assertDownload('elektrik-katalogu.pdf');
    }
    $this->get(route('catalog.file', [$pdf, 'download']))->assertTooManyRequests();
    $pdf->update(['is_active' => false]);
    $this->get(route('catalog.file', [$pdf, 'view']))->assertNotFound();
    $this->get(route('catalog.index'))->assertDontSee($pdf->name);
});

test('yönetilen PDF ve URL açılır, geçersiz dosya reddedilir', function () {
    Storage::fake('local');
    Storage::disk('local')->put('catalog-pdfs/katalog.pdf', "%PDF-1.4\n%%EOF");
    Storage::disk('local')->put('catalog-pdfs/sahte.pdf', 'html');
    $record = Catalog::create(['name' => 'Katalog', 'source' => 'upload', 'upload_path' => 'catalog-pdfs/katalog.pdf', 'is_active' => true]);
    $this->get(route('catalog.file', [$record, 'print']))->assertOk();
    $record->update(['upload_path' => 'catalog-pdfs/sahte.pdf']);
    $this->get(route('catalog.file', [$record, 'view']))->assertNotFound();
    $record->update(['source' => 'url', 'external_url' => 'https://example.com/catalog.pdf']);
    $this->get(route('catalog.file', [$record, 'view']))->assertRedirect('https://example.com/catalog.pdf');
    $record->update(['external_url' => 'javascript:alert(1)']);
    $this->get(route('catalog.file', [$record, 'view']))->assertNotFound();
});

test('referans sayfası yalnız yayımlanan firmaları gösterir ve panel işlemleri izin ister', function () {
    Reference::create(['name' => 'Açık firma', 'description' => 'Örnek açıklama', 'website' => 'https://example.com', 'is_active' => true]);
    Reference::create(['name' => 'Gizli firma', 'is_active' => false]);
    $this->get(route('reference.index'))->assertOk()->assertSee('Açık firma')->assertSee('https://example.com')->assertDontSee('Gizli firma')->assertSee('Resim yok');
    $user = User::factory()->create();
    expect($user->can('create', Catalog::class))->toBeFalse()->and($user->can('create', Reference::class))->toBeFalse();
    $user->givePermissionTo(Permission::findOrCreate('catalogs.create', 'web'));
    expect($user->can('create', Catalog::class))->toBeTrue()->and($user->can('create', Reference::class))->toBeFalse();
});

test('panelden PDF yüklenir ve referans oluşturulup düzenlenebilir', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('local');
    Storage::fake('public');
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    Livewire::test(CreateCatalog::class)
        ->fillForm(['name' => 'Panel PDF', 'source' => 'upload', 'cover_path' => UploadedFile::fake()->image('kapak.png'), 'upload_path' => UploadedFile::fake()->createWithContent('katalog.pdf', "%PDF-1.4\n%%EOF")])
        ->call('create')->assertHasNoFormErrors();
    $catalog = Catalog::where('name', 'Panel PDF')->sole();
    Storage::disk('local')->assertExists($catalog->upload_path);
    Storage::disk('public')->assertExists($catalog->cover_path);
    $this->get(route('catalog.index'))->assertSee(Storage::disk('public')->url($catalog->cover_path), false);
    $this->get(route('catalog.file', [$catalog, 'view']))->assertOk();

    Livewire::test(CreateReference::class)
        ->fillForm(['name' => 'Panel firması', 'website' => 'https://example.org'])->call('create')->assertHasNoFormErrors();
    $reference = Reference::where('name', 'Panel firması')->sole();
    Livewire::test(EditReference::class, ['record' => $reference->id])
        ->fillForm(['name' => 'Yeni firma adı'])->call('save')->assertHasNoFormErrors();
    $this->get(route('reference.index'))->assertSee('Yeni firma adı');
    Livewire::test(EditReference::class, ['record' => $reference->id])->callAction('delete');
    $this->assertModelMissing($reference);
});

test('ana sayfa yalnızca seçilen yayındaki referansları sıralı gösterir', function () {
    Reference::factory()->create(['name' => 'Daha sonra', 'show_on_home' => true, 'is_active' => true, 'sort_order' => 2]);
    Reference::factory()->create(['name' => 'Önce göster', 'show_on_home' => true, 'is_active' => true, 'sort_order' => 1]);
    Reference::factory()->create(['name' => 'Yalnız listede', 'show_on_home' => false, 'is_active' => true]);
    Reference::factory()->create(['name' => 'Yayın dışı', 'show_on_home' => true, 'is_active' => false]);

    $this->get(route('home'))->assertOk()
        ->assertSeeInOrder(['Önce göster', 'Daha sonra'])
        ->assertDontSee('Yalnız listede')->assertDontSee('Yayın dışı');
    $this->get(route('reference.index'))->assertOk()->assertSee('Yalnız listede')->assertDontSee('Yayın dışı');
});

test('katalog ve referans liste satırlarında silme yetkiye bağlıdır', function (string $model, string $page, string $prefix) {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('panel.access', 'web'), Permission::findOrCreate($prefix.'.viewAny', 'web'));
    $this->actingAs($user);
    $record = $model::factory()->create();
    $action = TestAction::make('delete')->table($record);
    Livewire::test($page)->assertActionHidden($action);
    $user->givePermissionTo(Permission::findOrCreate($prefix.'.delete', 'web'));
    Livewire::test($page)->callAction($action)->assertHasNoErrors();
    $this->assertModelMissing($record);
})->with([
    [Catalog::class, ListCatalogs::class, 'catalogs'],
    [Reference::class, ListReferences::class, 'references'],
]);
