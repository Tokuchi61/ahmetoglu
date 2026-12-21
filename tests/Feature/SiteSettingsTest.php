<?php

use App\Filament\Pages\ManageSiteSettings;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Settings\BrandingSettings;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\ProductSettings;
use App\Settings\SeoSettings;
use App\Settings\SocialMediaSettings;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\LaravelSettings\Support\SettingsCacheFactory;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    app()->setLocale('tr');
});

/** @param array<string> $permissions */
function settingsUser(array $permissions = [], bool $superAdmin = false): User
{
    $user = User::factory()->create();

    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }

    if ($superAdmin) {
        $user->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web'));
    }

    return $user;
}

function settingsPage(string $group): Testable
{
    return Livewire::withQueryParams(['group' => $group])->test(ManageSiteSettings::class);
}

dataset('settings groups', [
    'general' => [ManageSiteSettings::class, GeneralSettings::class, 'general', 'Genel Ayarlar'],
    'branding' => [ManageSiteSettings::class, BrandingSettings::class, 'branding', 'Kurumsal Kimlik'],
    'contact' => [ManageSiteSettings::class, ContactSettings::class, 'contact', 'İletişim Ayarları'],
    'social media' => [ManageSiteSettings::class, SocialMediaSettings::class, 'social_media', 'Sosyal Medya'],
    'product' => [ManageSiteSettings::class, ProductSettings::class, 'product', 'Ürün Ayarları'],
    'seo' => [ManageSiteSettings::class, SeoSettings::class, 'seo', 'SEO Ayarları'],
]);

test('settings migrations supply secure defaults and a complete closed week', function () {
    expect(app(GeneralSettings::class)->site_name)->toBe('Ahmetoğlu');
    expect(app(GeneralSettings::class)->maintenance_mode)->toBeFalse();
    expect(app(SeoSettings::class)->indexing_enabled)->toBeFalse()
        ->and(app(SeoSettings::class)->schema_enabled)->toBeTrue()
        ->and(app(SeoSettings::class)->sitemap_enabled)->toBeTrue()
        ->and(app(SeoSettings::class)->robots_disallow)->toBeNull();
    expect(app(BrandingSettings::class)->imageUrl('site_logo'))->toBeNull();
    expect(app(SocialMediaSettings::class)->facebook_active)->toBeFalse();
    $week = app(ContactSettings::class)->working_hours;
    expect($week)->toHaveCount(7);
    foreach ($week as $day) {
        ksort($day);
        expect($day)->toBe(['closing_time' => null, 'is_closed' => true, 'opening_time' => null]);
    }
    expect((new SeoSettings)->templates)->toBe([])->and((new SeoSettings)->profiles)->toBe([]);
    $this->assertDatabaseCount('settings', 49);
});

test('guests cannot open settings pages', function (string $page, string $settings, string $group, string $title) {
    $this->get($page::getUrl(['group' => $group]))->assertRedirect('/admin/login');
})->with('settings groups');

test('panel access alone cannot read any settings group', function (string $page, string $settings, string $group, string $title) {
    $this->actingAs(settingsUser(['panel.access']));

    $this->get($page::getUrl(['group' => $group]))->assertForbidden();
})->with('settings groups');

test('each group can be viewed without update permission', function (string $page, string $settings, string $group, string $title) {
    $this->actingAs(settingsUser(['panel.access', "settings.{$group}.view"]));

    $this->get($page::getUrl(['group' => $group]))->assertOk()->assertSee($title);
    $component = settingsPage($group);
    expect($component->instance()->form->isDisabled())->toBeTrue();
    $component->call('save')->assertForbidden();
})->with('settings groups');

test('update permission does not implicitly grant view permission', function (string $page, string $settings, string $group) {
    $this->actingAs(settingsUser(['panel.access', "settings.{$group}.update"]));

    $this->get($page::getUrl(['group' => $group]))->assertForbidden();
})->with('settings groups');

test('settings permissions stay isolated from other groups', function (string $page, string $settings, string $group) {
    $user = settingsUser(['panel.access', "settings.{$group}.view", "settings.{$group}.update"]);

    foreach (array_diff(['general', 'branding', 'contact', 'social_media', 'product', 'seo'], [$group]) as $otherGroup) {
        expect(Gate::forUser($user)->allows("settings.{$otherGroup}.view"))->toBeFalse();
        expect(Gate::forUser($user)->allows("settings.{$otherGroup}.update"))->toBeFalse();
    }
})->with('settings groups');

test('default Admin and Viewer roles cannot access settings without an explicit grant', function (string $role) {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $user->assignRole($role);
    $this->actingAs($user);

    $this->get(ManageSiteSettings::getUrl())->assertForbidden();
})->with(['Admin', 'Viewer']);

test('super admins can save each settings page', function (string $page, string $settings, string $group, string $title) {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage($group)->call('save')->assertHasNoFormErrors()
        ->assertNotified('Ayarlar başarıyla kaydedildi.');
    $this->get($page::getUrl(['group' => $group]))->assertOk()->assertSee($title);
})->with('settings groups');

test('seeding registers twelve settings permissions without granting them to default non privileged roles', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->assertDatabaseCount('permissions', 79);
    expect(Permission::where('name', 'like', 'settings.%')->count())->toBe(12);
    expect(Role::findByName('Admin')->permissions()->where('name', 'like', 'settings.%')->exists())->toBeFalse();
    expect(Role::findByName('Viewer')->permissions()->where('name', 'like', 'settings.%')->exists())->toBeFalse();
});

test('authorized editors save general settings and refresh the settings cache', function () {
    $this->actingAs(settingsUser(['panel.access', 'settings.general.view', 'settings.general.update']));
    $cache = app(SettingsCacheFactory::class)->build();
    expect(app(GeneralSettings::class)->site_name)->toBe('Ahmetoğlu');
    expect($cache->get(GeneralSettings::class)->site_name)->toBe('Ahmetoğlu');

    settingsPage('general')->fillForm([
        'site_name' => 'Yeni Site', 'company_legal_name' => 'Örnek Şirket',
        'site_slogan' => 'Birlikte üretiyoruz', 'company_description' => 'Kısa açıklama',
        'copyright_text' => 'Tüm hakları saklıdır.', 'maintenance_mode' => false,
    ])->call('save')->assertHasNoFormErrors()->assertNotified('Ayarlar başarıyla kaydedildi.');

    $payload = DB::table('settings')->where('group', 'general')->where('name', 'site_name')->value('payload');
    expect(json_decode($payload, flags: JSON_THROW_ON_ERROR))->toBe('Yeni Site');
    expect($cache->get(GeneralSettings::class)->site_name)->toBe('Yeni Site');
    app()->forgetInstance(GeneralSettings::class);
    expect(app(GeneralSettings::class)->site_name)->toBe('Yeni Site');
});

test('revoking an editor permission blocks subsequent Livewire saves', function () {
    $user = settingsUser(['panel.access', 'settings.general.view', 'settings.general.update']);
    $this->actingAs($user);
    $component = settingsPage('general');
    $user->revokePermissionTo('settings.general.update');

    $component->set('data.general.site_name', 'Yetkisiz değişiklik')->call('save')->assertForbidden();

    expect((new GeneralSettings)->site_name)->toBe('Ahmetoğlu');
});

test('view only users cannot save forged Livewire form state', function () {
    $this->actingAs(settingsUser(['panel.access', 'settings.general.view']));

    settingsPage('general')->set('data.general.site_name', 'Yetkisiz değişiklik')
        ->call('save')->assertForbidden();

    expect((new GeneralSettings)->site_name)->toBe('Ahmetoğlu');
});

test('revoking view permission blocks an already open settings page', function () {
    $user = settingsUser(['panel.access', 'settings.general.view', 'settings.general.update']);
    $this->actingAs($user);
    $component = settingsPage('general');
    $user->revokePermissionTo('settings.general.view');

    $component->call('save')->assertForbidden();

    expect((new GeneralSettings)->site_name)->toBe('Ahmetoğlu');
});

test('general settings validate required and length rules with Turkish messages', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('general')->fillForm(['site_name' => ''])->call('save')
        ->assertHasFormErrors(['site_name' => 'required'])->assertSee('alanı zorunludur.')
        ->assertNotNotified();
    settingsPage('general')->fillForm(['company_description' => str_repeat('x', 1001)])->call('save')
        ->assertHasFormErrors(['company_description' => 'max'])->assertNotNotified();
});

test('text settings reject array payloads without modifying the database', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('general')->set('data.general.site_name', ['unexpected'])->call('save')
        ->assertHasFormErrors(['site_name' => 'string'])->assertNotNotified();

    expect((new GeneralSettings)->site_name)->toBe('Ahmetoğlu');
});

test('contact settings persist sanitized maps and fixed weekday hours', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('contact')->fillForm([
        'phone' => '+90 (212) 555 12 12', 'alternative_phone' => '+90 216 555 12 12',
        'whatsapp' => '+90 532 555 12 12', 'fax' => '0212 555 12 13',
        'email' => 'iletisim@example.test', 'address' => 'Örnek adres, İstanbul',
        'google_maps_embed' => '<iframe src="https://www.google.com/maps/embed?pb=test" onload="alert(1)"></iframe>',
        'working_hours.monday.is_open' => true,
        'working_hours.monday.opening_time' => '09:00',
        'working_hours.monday.closing_time' => '18:00',
    ])->call('save')->assertHasNoFormErrors()->assertNotified();

    $contact = new ContactSettings;
    expect($contact->email)->toBe('iletisim@example.test');
    expect($contact->google_maps_embed)->toContain('loading="lazy"')->not->toContain('onload');
    expect($contact->working_hours['monday'])->toEqual(['opening_time' => '09:00', 'closing_time' => '18:00', 'is_closed' => false]);
    expect($contact->working_hours['sunday'])->toEqual(['opening_time' => null, 'closing_time' => null, 'is_closed' => true]);

    settingsPage('contact')->assertSet('data.contact.working_hours.monday.is_open', true)
        ->assertSet('data.contact.working_hours.sunday.is_open', false)
        ->set('data.contact.working_hours.monday.is_open', false)->call('save')->assertHasNoFormErrors();
    expect((new ContactSettings)->working_hours['monday'])->toEqual(['opening_time' => null, 'closing_time' => null, 'is_closed' => true]);
});

test('contact settings reject invalid phone email map and working hours', function (array $data, array $errors) {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('contact')->fillForm($data)->call('save')
        ->assertHasFormErrors($errors)->assertNotNotified();
    expect((new ContactSettings)->email)->toBeNull();
})->with([
    'phone' => [['phone' => 'invalid'], ['phone' => 'regex']],
    'too few digits' => [['phone' => '1 ( ) -  '], ['phone' => 'regex']],
    'email' => [['email' => 'invalid'], ['email' => 'email']],
    'map' => [['google_maps_embed' => '<iframe src="https://evil.test"></iframe>'], ['google_maps_embed']],
    'open day requires times' => [['working_hours.monday.is_open' => true], ['working_hours.monday.opening_time' => 'required', 'working_hours.monday.closing_time' => 'required']],
    'closing before opening' => [[
        'working_hours.monday.is_open' => true, 'working_hours.monday.opening_time' => '18:00', 'working_hours.monday.closing_time' => '09:00',
    ], ['working_hours.monday.closing_time' => 'after']],
    'equal times' => [[
        'working_hours.monday.is_open' => true, 'working_hours.monday.opening_time' => '09:00', 'working_hours.monday.closing_time' => '09:00',
    ], ['working_hours.monday.closing_time' => 'after']],
]);

test('active social platforms require their own HTTPS URL', function (array $data, array $errors) {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('social_media')->fillForm($data)->call('save')
        ->assertHasFormErrors($errors)->assertNotNotified();
})->with([
    'active without URL' => [['facebook_active' => true], ['facebook_url' => 'required']],
    'wrong platform' => [['instagram_url' => 'https://evil.test/profile'], ['instagram_url' => 'regex']],
    'unsafe protocol' => [['x_url' => 'javascript:alert(1)'], ['x_url']],
    'insecure transport' => [['youtube_url' => 'http://youtube.com/company'], ['youtube_url' => 'regex']],
]);

test('invalid clock values are rejected before working hours are saved', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('contact')->set('data.contact.working_hours.monday.is_open', true)
        ->set('data.contact.working_hours.monday.opening_time', '25:00')
        ->set('data.contact.working_hours.monday.closing_time', '18:00')->call('save')
        ->assertHasFormErrors(['working_hours.monday.opening_time' => 'date_format'])->assertNotNotified();

    expect((new ContactSettings)->working_hours['monday']['is_closed'])->toBeTrue();
});

test('social platform links and active states persist independently', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('social_media')->fillForm([
        'facebook_url' => 'https://www.facebook.com/company', 'facebook_active' => true,
        'instagram_url' => 'https://instagram.com/company', 'instagram_active' => false,
        'youtube_url' => 'https://youtube.com/@company', 'youtube_active' => true,
        'x_url' => 'https://x.com/company', 'x_active' => true,
    ])->call('save')->assertHasNoFormErrors()->assertNotified();

    $social = new SocialMediaSettings;
    expect($social->facebook_active)->toBeTrue();
    expect($social->instagram_active)->toBeFalse();
    expect($social->x_url)->toBe('https://x.com/company');
});

test('SEO settings store plain verification tokens and metadata', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('seo')->fillForm([
        'meta_title' => 'Örnek başlık', 'meta_description' => 'Örnek açıklama', 'title_suffix' => ' | Şirket',
        'indexing_enabled' => true, 'google_verification_code' => 'google_test-123', 'bing_verification_code' => 'BING123',
    ])->call('save')->assertHasNoFormErrors()->assertNotified();

    expect((new SeoSettings)->indexing_enabled)->toBeTrue();
    expect((new SeoSettings)->google_verification_code)->toBe('google_test-123');
});

test('SEO verification fields reject HTML', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('seo')->fillForm(['google_verification_code' => '<meta name="evil">'])
        ->call('save')->assertHasFormErrors(['google_verification_code' => 'regex'])->assertNotNotified();
    expect((new SeoSettings)->google_verification_code)->toBeNull();
});

test('branding images upload with generated names and support replacement removal and URL resolution', function () {
    Storage::fake('public');
    $this->actingAs(settingsUser(superAdmin: true));
    $image = UploadedFile::fake()->image('company-logo.png', 200, 100);

    settingsPage('branding')->fillForm(['site_logo' => $image])
        ->call('save')->assertHasNoFormErrors()->assertNotified();

    $path = (new BrandingSettings)->site_logo;
    expect($path)->toStartWith('site-branding/')->not->toContain('company-logo');
    Storage::disk('public')->assertExists($path);
    expect((new BrandingSettings)->imageUrl('site_logo'))->toBe(Storage::disk('public')->url($path));

    settingsPage('branding')->call('save')->assertHasNoFormErrors();
    expect((new BrandingSettings)->site_logo)->toBe($path);

    settingsPage('branding')->fillForm(['site_logo' => null])->call('save')->assertHasNoFormErrors();
    expect((new BrandingSettings)->site_logo)->toBeNull();
});

test('branding fields reject scripts oversized files and oversized dimensions', function (string $type) {
    Storage::fake('public');
    $this->actingAs(settingsUser(superAdmin: true));
    $file = match ($type) {
        'svg' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        'large file' => UploadedFile::fake()->image('logo.png')->size(2049),
        'large dimensions' => UploadedFile::fake()->image('logo.png', 4097, 1),
    };

    settingsPage('branding')->fillForm(['site_logo' => $file])
        ->call('save')->assertHasFormErrors(['site_logo'])->assertNotNotified();
    expect((new BrandingSettings)->site_logo)->toBeNull();
    Storage::disk('public')->assertDirectoryEmpty('site-branding');
})->with(['svg', 'large file', 'large dimensions']);

test('branding fields reject existing paths that do not belong to the field', function () {
    Storage::fake('public');
    Storage::disk('public')->put('private-file.png', 'private content');
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('branding')->set('data.branding.site_logo', ['private-file.png'])
        ->call('save')->assertHasFormErrors(['site_logo']);
    expect((new BrandingSettings)->site_logo)->toBeNull();
    Storage::disk('public')->assertExists('private-file.png');
});

test('favicon accepts PNG only and enforces its smaller size limit', function (string $type) {
    Storage::fake('public');
    $this->actingAs(settingsUser(superAdmin: true));
    $file = $type === 'jpeg' ? UploadedFile::fake()->image('favicon.jpg') : UploadedFile::fake()->image('favicon.png')->size(513);

    settingsPage('branding')->fillForm(['favicon' => $file])
        ->call('save')->assertHasFormErrors(['favicon'])->assertNotNotified();
    expect((new BrandingSettings)->favicon)->toBeNull();
})->with(['jpeg', 'large PNG']);

test('unknown fields cannot modify other settings groups or add arbitrary weekday data', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('general')->set('data.general.indexing_enabled', true)->set('data.general.unexpected', 'value')
        ->call('save')->assertHasNoFormErrors();
    expect((new SeoSettings)->indexing_enabled)->toBeFalse();
    $this->assertDatabaseMissing('settings', ['group' => 'general', 'name' => 'unexpected']);

    settingsPage('contact')->set('data.contact.working_hours.extra', ['is_closed' => false])
        ->set('data.contact.working_hours.monday.extra', 'value')->call('save')->assertHasNoFormErrors();
    expect((new ContactSettings)->working_hours)->toHaveCount(7);
    expect((new ContactSettings)->working_hours['monday'])->not->toHaveKey('extra');
});

test('public maintenance mode returns 503 while the panel stays accessible', function () {
    $settings = app(GeneralSettings::class);
    $settings->maintenance_mode = true;
    $settings->save();

    $this->get('/')->assertStatus(503)->assertHeader('Retry-After', '3600')->assertSee('bakım');
    $this->get('/admin/login')->assertOk();
    $this->actingAs(settingsUser(superAdmin: true))->get(ManageSiteSettings::getUrl())->assertOk();
});

test('public indexing is disabled by default and can be explicitly enabled', function () {
    $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $settings = app(SeoSettings::class);
    $settings->indexing_enabled = true;
    $settings->save();

    $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
});

test('only permitted tabs and settings data are available to the user', function () {
    $this->actingAs(settingsUser(['panel.access', 'settings.contact.view']));

    $this->get(ManageSiteSettings::getUrl())->assertOk()->assertSee('İletişim Ayarları')
        ->assertDontSee('Genel Ayarlar')->assertDontSee('Kurumsal Kimlik')
        ->assertDontSee('Sosyal Medya')->assertDontSee('SEO Ayarları');
    $component = Livewire::test(ManageSiteSettings::class)->assertSet('activeGroup', 'contact');

    expect($component->get('data'))->toHaveKeys(['contact'])->not->toHaveKeys(['general', 'branding', 'social_media', 'product', 'seo']);
});

test('direct URLs cannot select unauthorized or unknown groups', function (string $group) {
    $this->actingAs(settingsUser(['panel.access', 'settings.general.view']));

    $this->get(ManageSiteSettings::getUrl(['group' => $group]))->assertForbidden();
})->with(['branding', 'contact', 'social_media', 'product', 'seo', 'unknown']);

test('tampering with the active group cannot expose or update an unauthorized group', function () {
    $this->actingAs(settingsUser(['panel.access', 'settings.general.view', 'settings.general.update']));

    settingsPage('general')->set('data.seo.meta_title', 'Yetkisiz başlık')
        ->set('activeGroup', 'seo')->assertForbidden();

    expect((new SeoSettings)->meta_title)->toBeNull();
});

test('switching tabs preserves drafts and saves only the active group', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    $component = settingsPage('general')->fillForm(['site_name' => 'Genel taslak'])
        ->set('activeGroup', 'seo')->fillForm(['meta_title' => 'SEO taslağı', 'google_verification_code' => '<invalid>'])
        ->set('activeGroup', 'general')->assertFormSet(['site_name' => 'Genel taslak'])
        ->call('save')->assertHasNoFormErrors()->assertNotified();

    expect((new GeneralSettings)->site_name)->toBe('Genel taslak');
    expect((new SeoSettings)->meta_title)->toBeNull();
    $component->set('activeGroup', 'seo')->assertFormSet(['meta_title' => 'SEO taslağı'])
        ->fillForm(['google_verification_code' => 'valid-token'])->call('save')->assertHasNoFormErrors();
    expect((new SeoSettings)->meta_title)->toBe('SEO taslağı');
    expect((new GeneralSettings)->site_name)->toBe('Genel taslak');
});

test('inactive branding drafts do not upload files while another group is saved', function () {
    Storage::fake('public');
    $this->actingAs(settingsUser(superAdmin: true));

    $component = settingsPage('branding')->fillForm(['site_logo' => UploadedFile::fake()->image('logo.png', 50, 50)])
        ->set('activeGroup', 'general')->fillForm(['site_name' => 'Site adı'])
        ->call('save')->assertHasNoFormErrors();

    expect((new BrandingSettings)->site_logo)->toBeNull();
    Storage::disk('public')->assertDirectoryEmpty('site-branding');

    $component->set('activeGroup', 'branding')->call('save')->assertHasNoFormErrors();
    $path = (new BrandingSettings)->site_logo;
    expect($path)->toBeString()->toStartWith('site-branding/');
    Storage::disk('public')->assertExists($path);
});

test('mixed view and update permissions follow the active group', function () {
    $this->actingAs(settingsUser(['panel.access', 'settings.general.view', 'settings.general.update', 'settings.seo.view']));
    $component = settingsPage('general');
    expect($component->instance()->form->isDisabled())->toBeFalse();

    $component->set('activeGroup', 'seo');
    expect($component->instance()->form->isDisabled())->toBeTrue();
    $component->set('data.seo.meta_title', 'Yetkisiz değişiklik')->call('save')->assertForbidden();
    expect((new SeoSettings)->meta_title)->toBeNull();
});

test('saving a group cannot overwrite injected drafts from other groups', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('general')->set('data.seo.indexing_enabled', true)
        ->set('data.contact.email', 'injected@example.test')->fillForm(['site_name' => 'İzinli değişiklik'])
        ->call('save')->assertHasNoFormErrors();

    expect((new GeneralSettings)->site_name)->toBe('İzinli değişiklik');
    expect((new SeoSettings)->indexing_enabled)->toBeFalse();
    expect((new ContactSettings)->email)->toBeNull();
    expect((new SeoSettings)->templates)->toBe([])->and((new SeoSettings)->profiles)->toBe([]);
    $this->assertDatabaseCount('settings', 49);
});

test('revoked inactive groups disappear along with their loaded draft data', function () {
    $user = settingsUser(['panel.access', 'settings.general.view', 'settings.seo.view']);
    $this->actingAs($user);
    $component = settingsPage('seo')->set('activeGroup', 'general');
    $user->revokePermissionTo('settings.seo.view');

    $component->call('$refresh')->assertDontSee('SEO Ayarları');

    expect($component->get('data'))->not->toHaveKey('seo');
    expect($component->get('loadedGroups'))->not->toContain('seo');
});

test('the panel exposes one site settings navigation item', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    $this->get(ManageSiteSettings::getUrl())->assertOk()->assertSee('Site Ayarları');
    $groups = collect(Filament::getNavigation())->filter(fn ($group): bool => filled($group->getLabel()))->values();
    expect($groups->map(fn ($group): string => $group->getLabel())->all())
        ->toBe(['Ürün Yönetimi', 'İçerik Yönetimi', 'Kullanıcı Yönetimi', 'Yönetim']);
    $labels = $groups->map(fn ($group): array => collect($group->getItems())->map(fn ($item): string => $item->getLabel())->values()->all());
    expect($labels[1])->toContain('Sayfalar');
    expect($labels[2])->toContain('Kullanıcılar', 'Roller', 'İzinler');
    expect($labels[3])->toBe(['Önbellek Yönetimi', 'Yedekler ve Veri Dosyaları', 'Site Ayarları']);
    $items = $groups->flatMap(fn ($group): iterable => $group->getItems());

    expect($items->filter(fn ($item): bool => $item->getLabel() === 'Site Ayarları'))->toHaveCount(1);
});

test('obsolete settings page routes are no longer registered', function (string $group) {
    $this->actingAs(settingsUser(superAdmin: true));

    $this->get('/admin/settings/'.$group)->assertNotFound();
})->with(['general', 'branding', 'contact', 'social-media', 'seo']);

test('native tabs show the save action for the active group', function () {
    $this->actingAs(settingsUser(superAdmin: true));

    settingsPage('general')->assertSee('role="tablist"', false)->assertSee('Genel ayarları kaydet')
        ->set('activeGroup', 'branding')->assertSee('Kurumsal kimliği kaydet')->assertSee('Logo ve site simgesi')
        ->set('activeGroup', 'contact')->assertSee('İletişim ayarlarını kaydet')->assertSee('Haftalık çalışma saatleri')
        ->assertSee('Pazartesi açılış saati')->assertSee('Pazar kapanış saati')
        ->set('activeGroup', 'social_media')->assertSee('Sosyal medya ayarlarını kaydet')
        ->set('activeGroup', 'seo')->assertSee('SEO ayarlarını kaydet')->assertSee('Site doğrulaması');
});

test('teknik SEO ayarları robots komutu enjeksiyonunu reddeder ve haritayı kapatabilir', function () {
    $this->actingAs(settingsUser(superAdmin: true));
    $panel = settingsPage('seo')->assertSee('SEO denetimini çalıştır');
    $panel->set('data.seo.robots_disallow', "/ornek\nUser-agent: *")->call('save')->assertHasErrors(['data.seo.robots_disallow']);
    $panel->set('data.seo.robots_disallow', '/urunler/ozel')->set('data.seo.indexing_enabled', true)->set('data.seo.sitemap_enabled', false)->call('save')->assertHasNoFormErrors();
    $this->get('/robots.txt')->assertSee('Disallow: /urunler/ozel')->assertDontSee('Sitemap:');
    $this->get('/sitemap.xml')->assertNotFound();
});

test('teknik denetim SEO izniyle açılır ve izinsiz kullanıcıya sunulmaz', function () {
    $this->actingAs(settingsUser(['panel.access', 'settings.seo.view']));
    settingsPage('seo')->mountAction('technicalAudit')->assertActionMounted('technicalAudit')->assertMountedActionModalSee('SEO denetimi hazırlanıyor');
    $this->actingAs(settingsUser(['panel.access', 'settings.general.view']));
    settingsPage('general')->assertDontSee('SEO denetimini çalıştır')->set('activeGroup', 'seo')->assertForbidden();
});
