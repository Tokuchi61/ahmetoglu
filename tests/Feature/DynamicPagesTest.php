<?php

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('tr');
});

test('published pages render sanitized content and page specific seo', function () {
    $page = Page::factory()->create(['title' => 'Hakkımızda', 'slug' => 'hakkimizda', 'is_active' => true,
        'content' => '<h2>Hakkımızda</h2><h2>Biz kimiz?</h2><p>Kurumsal metin <strong>kalın</strong></p><script>alert(1)</script><a href="javascript:alert(1)">Bağlantı</a><iframe src="https://evil.example"></iframe><p style="position:fixed" onclick="alert(1)">Güvenli</p>',
        'meta_title' => 'Kurumsal SEO', 'meta_description' => 'Kurumsal SEO açıklaması']);

    $this->get(route('page.show', $page->slug))->assertOk()->assertSee('data-page-heading', false)->assertDontSee('Kurumsal sayfalar')->assertDontSee('<h2>Hakkımızda</h2>', false)->assertSee('<h2>Biz kimiz?</h2>', false)
        ->assertSee('<strong>kalın</strong>', false)->assertSee('<title>Kurumsal SEO</title>', false)
        ->assertSee('Kurumsal SEO açıklaması')->assertDontSee('javascript:', false)->assertDontSee('onclick=', false)
        ->assertDontSee('position:fixed', false)->assertDontSee('evil.example')->assertDontSee('alert(1)', false)
        ->assertSee('href="'.route('page.show', $page->slug).'"', false);
    expect($page->content)->not->toContain('<script', '<iframe', 'onclick=', 'position:fixed');
});

test('inactive and trashed pages are not public or linked', function () {
    $inactive = Page::factory()->create(['title' => 'Gizli sayfa']);
    $deleted = Page::factory()->create(['title' => 'Silinen sayfa', 'is_active' => true]);
    $deleted->delete();

    $this->get(route('page.show', $inactive->slug))->assertNotFound();
    $this->get(route('page.show', $deleted->slug))->assertNotFound();
    $this->get(route('home'))->assertOk()->assertDontSee('Gizli sayfa')->assertDontSee('Silinen sayfa');
});

test('legacy unsafe html is sanitized again on public output with fallback metadata', function () {
    $page = Page::factory()->create(['title' => 'Güvenli başlık', 'is_active' => true]);
    DB::table('pages')->where('id', $page->id)->update([
        'content' => '<p>Elektrik &amp; enerji</p><script>alert(1)</script><img src=x onerror="alert(1)">',
    ]);

    $this->get(route('page.show', $page->slug))->assertOk()->assertSee('<title>Güvenli başlık</title>', false)
        ->assertSee('<p>Elektrik &amp; enerji</p>', false)->assertDontSee('onerror=', false)->assertDontSee('alert(1)', false);
});

test('authorized editors create and update pages through separate Filament pages', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));

    Livewire::test(CreatePage::class)->assertSee('SEO ve Paylaşım')->assertSee('Yayın bilgileri')->fillForm(['title' => 'Kurumsal', 'slug' => 'kurumsal', 'content' => '<p>Sayfa içeriği</p>', 'is_active' => false])
        ->call('create')->assertHasNoFormErrors()->assertNotified();
    $page = Page::where('slug', 'kurumsal')->sole();
    expect($page->is_active)->toBeFalse();
    Livewire::test(EditPage::class, ['record' => $page->id])->fillForm(['title' => 'Yeni başlık', 'is_active' => true])
        ->call('save')->assertHasNoFormErrors()->assertNotified();
    expect($page->fresh()->title)->toBe('Yeni başlık');
    $this->get(route('page.show', $page->slug))->assertOk()->assertSee('Yeni başlık');
});

test('slug validation rejects duplicates including trash and invalid paths', function (string $slug, string $rule) {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    $existing = Page::factory()->create(['slug' => 'reserved']);
    $existing->delete();
    Livewire::test(CreatePage::class)->fillForm(['title' => 'Sayfa', 'slug' => $slug, 'content' => '<p>Metin</p>'])
        ->call('create')->assertHasFormErrors(['slug' => $rule]);
    $this->assertDatabaseCount('pages', 1);
})->with([['reserved', 'unique'], ['../admin', 'regex'], ['Invalid Slug', 'regex']]);

test('page permissions grant only the named ability', function (string $ability) {
    $user = User::factory()->create();
    $permission = Permission::findOrCreate('pages.'.$ability);
    $user->givePermissionTo($permission);
    $page = Page::factory()->create();
    if (in_array($ability, ['restore', 'forceDelete'])) {
        $page->delete();
    }
    $subject = in_array($ability, ['viewAny', 'create']) ? Page::class : $page;

    expect(Gate::forUser($user)->allows($ability, $subject))->toBeTrue();
    $user->revokePermissionTo($permission);
    expect(Gate::forUser($user->fresh())->allows($ability, $subject))->toBeFalse();
})->with(['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete']);

test('read only users cannot access create or edit pages or write actions', function () {
    $user = User::factory()->create();
    foreach (['panel.access', 'pages.viewAny', 'pages.view'] as $name) {
        $user->givePermissionTo(Permission::findOrCreate($name));
    }
    $page = Page::factory()->create();
    $this->actingAs($user);
    $this->get('/admin/pages/create')->assertForbidden();
    $this->get('/admin/pages/'.$page->id.'/edit')->assertForbidden();
    Livewire::test(ListPages::class)->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('edit')->table($page))
        ->assertActionHidden(TestAction::make('delete')->table($page));
});

test('page trash filters restoration and permanent deletion preserve permissions', function () {
    $user = User::factory()->create();
    foreach (['pages.viewAny', 'pages.delete', 'pages.restore', 'pages.forceDelete'] as $name) {
        $user->givePermissionTo(Permission::findOrCreate($name));
    }
    $this->actingAs($user);
    $page = Page::factory()->create(['is_active' => true]);
    Livewire::test(ListPages::class)->callAction(TestAction::make('delete')->table($page));
    $this->assertSoftDeleted($page);
    Livewire::test(ListPages::class)->assertCanNotSeeTableRecords([$page])->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$page])->callAction(TestAction::make('restore')->table($page));
    $this->assertNotSoftDeleted($page);
    $page->fresh()->delete();
    Livewire::test(ListPages::class)->filterTable('trashed', false)->callAction(TestAction::make('forceDelete')->table($page));
    $this->assertModelMissing($page);
});

test('page filters and sorting use the requested publication state', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    $first = Page::factory()->create(['title' => 'A Sayfa', 'is_active' => true]);
    $second = Page::factory()->create(['title' => 'Z Sayfa']);
    Livewire::test(ListPages::class)->sortTable('title', 'desc')->assertCanSeeTableRecords([$second, $first], inOrder: true)
        ->filterTable('is_active', true)->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second]);
    Livewire::test(ListPages::class)->assertCanNotSeeTableRecords([$second])->resetTableFilters()->assertCanSeeTableRecords([$first, $second]);
});

test('menu and footer visibility are independent and require publication', function (bool $menu, bool $footer) {
    $page = Page::factory()->create(['is_active' => true, 'show_in_menu' => $menu, 'show_in_footer' => $footer]);
    $response = $this->get(route('home'))->assertOk();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $url = route('page.show', $page->slug);

    expect($xpath->query('//header//a[@href="'.$url.'"]')->length)->toBe($menu ? 2 : 0);
    expect($xpath->query('//footer//a[@href="'.$url.'"]')->length)->toBe($footer ? 1 : 0);
    $this->get($url)->assertOk();

    $page->update(['is_active' => false]);
    $this->get(route('home'))->assertOk()->assertDontSee($url);
    $this->get($url)->assertNotFound();
})->with([[false, false], [true, false], [false, true], [true, true]]);

test('deleted pages are hidden even when both visibility options are enabled', function () {
    $page = Page::factory()->create(['is_active' => true, 'show_in_menu' => true, 'show_in_footer' => true]);
    $page->delete();
    $this->get(route('home'))->assertOk()->assertDontSee(route('page.show', $page->slug));
});

test('page editors can change independent visibility options', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN)));
    Livewire::test(CreatePage::class)->fillForm(['title' => 'Görünürlük', 'slug' => 'gorunurluk', 'content' => '<p>İçerik</p>',
        'show_in_menu' => true, 'show_in_footer' => false])->call('create')->assertHasNoFormErrors();
    $page = Page::where('slug', 'gorunurluk')->sole();
    expect($page->show_in_menu)->toBeTrue();
    expect($page->show_in_footer)->toBeFalse();
    Livewire::test(EditPage::class, ['record' => $page->id])->fillForm(['show_in_menu' => false, 'show_in_footer' => true])
        ->call('save')->assertHasNoFormErrors();
    expect($page->fresh()->show_in_menu)->toBeFalse();
    expect($page->fresh()->show_in_footer)->toBeTrue();
});

test('üst ve alt menüler ürünlere bağlanır ve iletişim ana menüde yer alır', function () {
    $document = new DOMDocument;
    $document->loadHTML($this->get(route('home'))->assertOk()->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    expect($xpath->query('//header//a[contains(@href, "#")]')->length)->toBe(0);
    expect($xpath->query('(//footer//ul)[1]//a[contains(@href, "#")]')->length)->toBe(0);
    expect($xpath->query('//header//a[@href="'.route('home').'"]')->length)->toBeGreaterThan(0);
    $catalog = route('product.index');
    $contact = route('contact.show');
    expect($xpath->query('//header//nav//a[@href="'.$catalog.'" and normalize-space(.)="Ürünler"]')->length)->toBe(2);
    expect($xpath->query('(//footer//ul)[1]//a[@href="'.$catalog.'" and normalize-space(.)="Ürünler"]')->length)->toBe(1);
    expect($xpath->query('//header//li/a[@href="'.$contact.'"]')->length)->toBe(2);
    expect($xpath->query('//header//a[@href="'.$contact.'" and normalize-space(.)="İletişim"]')->length)->toBe(2);
});
