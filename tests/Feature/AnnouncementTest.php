<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AnnouncementPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('ana sayfa yalnız yayındaki ilk altı duyuruyu sıralı gösterir', function () {
    $this->get(route('home'))->assertOk()->assertSee('Henüz yayımlanmış duyuru yok.');
    Announcement::factory()->create(['title' => 'Taslak duyuru', 'is_active' => false]);
    foreach (range(1, 7) as $index) {
        Announcement::factory()->create(['title' => 'Yayındaki duyuru '.$index, 'is_active' => true, 'sort_order' => $index]);
    }
    $this->get(route('home'))->assertOk()->assertSeeInOrder(['Yayındaki duyuru 1', 'Yayındaki duyuru 2'])
        ->assertSee('Yayındaki duyuru 6')->assertDontSee('Yayındaki duyuru 7')->assertDontSee('Taslak duyuru')->assertDontSee('Henüz yayımlanmış duyuru yok.');
});

test('duyuru metni kaçışlanır geçersiz bağlantı ve ikon güvenle ele alınır', function () {
    Announcement::factory()->create(['title' => '<script>zarar()</script>', 'description' => '<img src=x onerror=alert(1)>',
        'icon' => '../invalid', 'link_url' => 'javascript:alert(1)', 'is_active' => true]);
    Announcement::factory()->create(['title' => 'Bağlantılı duyuru', 'link_url' => 'https://example.test/katalog', 'link_label' => 'Kataloğu inceleyin', 'is_active' => true]);
    $this->get(route('home'))->assertOk()->assertSee('&lt;script&gt;zarar()', false)
        ->assertDontSee('<script>zarar()', false)->assertDontSee('<img src=x', false)
        ->assertDontSee('href="javascript:', false)->assertSee('href="https://example.test/katalog"', false)->assertSee('Kataloğu inceleyin');
});

test('Filament panelinden duyuru oluşturulur düzenlenir ve silinir', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    Livewire::test(CreateAnnouncement::class)->fillForm(['title' => 'Yeni duyuru', 'description' => 'İlk açıklama',
        'icon' => 'heroicon-o-clock', 'is_active' => true, 'sort_order' => 2])->call('create')->assertHasNoFormErrors();
    $announcement = Announcement::where('title', 'Yeni duyuru')->sole();
    expect($announcement->icon)->toBe('heroicon-o-clock');
    $this->get(route('home'))->assertSee('Yeni duyuru');
    Livewire::test(EditAnnouncement::class, ['record' => $announcement->id])->fillForm(['title' => 'Güncel duyuru', 'is_active' => false])->call('save')->assertHasNoFormErrors();
    $this->get(route('home'))->assertDontSee('Güncel duyuru');
    Livewire::test(EditAnnouncement::class, ['record' => $announcement->id])->callAction('delete')->assertHasNoErrors();
    $this->assertModelMissing($announcement);
});

test('duyuru formu geçersiz alanları kaydetmez', function (array $invalid, array $errors) {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    Livewire::test(CreateAnnouncement::class)->fillForm(array_replace([
        'title' => 'Geçerli başlık', 'description' => 'Geçerli açıklama', 'icon' => 'heroicon-o-megaphone', 'sort_order' => 0,
    ], $invalid))->call('create')->assertHasFormErrors($errors);
    $this->assertDatabaseCount('announcements', 0);
})->with([
    [['title' => '', 'description' => ''], ['title' => 'required', 'description' => 'required']],
    [['icon' => 'arbitrary-icon'], ['icon']],
    [['link_url' => 'javascript:alert(1)'], ['link_url']],
    [['description' => str_repeat('a', 2001)], ['description' => 'max']],
    [['sort_order' => -1], ['sort_order' => 'min']],
]);

test('duyuru izinleri eylem bazında ve guard ile sınırlandırılır', function () {
    $user = User::factory()->create();
    $announcement = Announcement::factory()->create();
    foreach (['viewAny', 'view', 'create', 'update', 'delete'] as $ability) {
        expect($user->can($ability, in_array($ability, ['viewAny', 'create']) ? Announcement::class : $announcement))->toBeFalse();
    }
    $user->givePermissionTo(Permission::findOrCreate('announcements.viewAny', 'web'));
    $this->actingAs($user);
    $this->get(AnnouncementResource::getUrl('create'))->assertForbidden();
    Livewire::test(ListAnnouncements::class)->assertActionHidden(TestAction::make('delete')->table($announcement));
    $user->givePermissionTo(Permission::findOrCreate('announcements.delete', 'web'));
    Livewire::test(ListAnnouncements::class)->callAction(TestAction::make('delete')->table($announcement))->assertHasNoErrors();
    $this->assertModelMissing($announcement);
    expect($user->can('create', Announcement::class))->toBeFalse();
});

test('duyuru izin tohumu tekrarlanabilir ve mevcut rollere yetki atamaz', function () {
    $user = User::factory()->create();
    $this->seed(AnnouncementPermissionsSeeder::class);
    $this->seed(AnnouncementPermissionsSeeder::class);
    expect(Permission::where('name', 'like', 'announcements.%')->count())->toBe(5)
        ->and($user->can('create', Announcement::class))->toBeFalse();
});

test('duyuru tablosu arama sıralama ve kalıcı filtreleri destekler', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    $first = Announcement::factory()->create(['title' => 'Çalışma saati', 'icon' => 'heroicon-o-clock', 'is_active' => true, 'sort_order' => 1]);
    $second = Announcement::factory()->create(['title' => 'Teslimat bilgisi', 'icon' => 'heroicon-o-truck', 'is_active' => false, 'sort_order' => 2]);
    Livewire::test(ListAnnouncements::class)->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->filterTable('is_active', true)->assertCanNotSeeTableRecords([$second]);
    Livewire::test(ListAnnouncements::class)->assertCanNotSeeTableRecords([$second])->resetTableFilters()
        ->filterTable('icon', 'heroicon-o-truck')->assertCanSeeTableRecords([$second])->assertCanNotSeeTableRecords([$first])
        ->resetTableFilters()->searchTable('Çalışma')->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second])
        ->searchTable('')->sortTable('sort_order', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true);
    $table = Livewire::test(ListAnnouncements::class)->instance()->getTable();
    expect($table->persistsColumnsInSession())->toBeTrue()->and($table->hasReorderableColumns())->toBeTrue();
});
