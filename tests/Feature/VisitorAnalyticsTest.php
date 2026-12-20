<?php

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Widgets\BrowserDistributionChart;
use App\Filament\Widgets\DeviceDistributionChart;
use App\Filament\Widgets\PopularContentChart;
use App\Filament\Widgets\ResponseTimeChart;
use App\Filament\Widgets\VisitorStats;
use App\Filament\Widgets\VisitTrendChart;
use App\Models\Category;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\ViewCount;
use App\Services\VisitorAnalytics;
use Database\Seeders\AnalyticsPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const DESKTOP_VISITOR_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('ürün kategori ve sayfa ziyaretleri paket ilişkisiyle ve anonim oturumla kaydedilir', function () {
    $category = Category::factory()->create(['is_active' => true]);
    $product = Product::factory()->create(['category_id' => $category->id, 'is_active' => true]);
    $page = Page::factory()->create(['is_active' => true]);
    $this->withHeaders(['User-Agent' => DESKTOP_VISITOR_AGENT])->withSession(['visitor_test' => true]);
    $this->withCookie(config('session.cookie'), session()->getId());
    $this->get(route('product.show', $product->slug))->assertOk();
    $this->get(route('category.show', $category->slug))->assertOk();
    $this->get(route('page.show', $page->slug))->assertOk();
    $this->assertDatabaseCount('view_counts', 3);
    expect($product->visitLogs()->count())->toBe(1)->and($category->visitLogs()->count())->toBe(1)
        ->and($page->visitLogs()->count())->toBe(1)
        ->and(ViewCount::distinct()->count('visitor_hash'))->toBe(1)
        ->and(ViewCount::where('device_type', 'desktop')->count())->toBe(3);
});

test('ham istek verileri ve adres sorguları ziyaret kaydında tutulmaz', function () {
    $this->withHeaders(['User-Agent' => DESKTOP_VISITOR_AGENT, 'Cookie' => 'private_token=secret', 'Referer' => 'https://referrer.example/path?secret=hidden'])
        ->get(route('home').'?email=private@example.test')->assertOk();
    $view = ViewCount::sole();
    expect($view->url)->toBe('/')->and($view->referer)->toBe('referrer.example')
        ->and($view->visitor_hash)->toHaveLength(64)->and($view->browser)->toBe('Chrome');
    foreach (['ip', 'headers', 'request', 'useragent', 'languages', 'visitor_id', 'visitor_type', 'geo_raw', 'extra_attributes'] as $field) {
        expect($view->{$field})->toBeNull();
    }
});

test('telefon ve tablet ziyaretleri doğru cihaz grubuna yazılır', function (string $agent, string $device) {
    $this->withHeader('User-Agent', $agent)->get(route('home'))->assertOk();
    expect(ViewCount::sole()->device_type)->toBe($device);
})->with([
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1', 'phone'],
    ['Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Version/17.0 Mobile/15E148 Safari/604.1', 'tablet'],
]);

test('bot ön yükleme AJAX ve gizlilik tercihli istekler sayılmaz', function (array $headers) {
    $this->withHeaders(array_replace(['User-Agent' => DESKTOP_VISITOR_AGENT], $headers))->get(route('home'))->assertOk();
    $this->assertDatabaseCount('view_counts', 0);
})->with([
    [['User-Agent' => 'Googlebot/2.1 (+http://www.google.com/bot.html)']],
    [['Purpose' => 'prefetch']],
    [['Sec-Purpose' => 'prefetch;prerender']],
    [['X-Requested-With' => 'XMLHttpRequest']],
    [['DNT' => '1']],
    [['Sec-GPC' => '1']],
    [['User-Agent' => '']],
]);

test('HEAD hatalı sayfa ve yönetici trafiği sayılmaz', function () {
    $this->withHeader('User-Agent', DESKTOP_VISITOR_AGENT);
    $this->head(route('home'))->assertOk();
    $this->get('/urun/olmayan-urun')->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('home'))->assertOk();
    $this->get('/admin/login')->assertRedirect();
    $this->assertDatabaseCount('view_counts', 0);
});

test('ziyaret takibi kapatılabilir ve sayaç hatası sayfayı bozmaz', function () {
    config(['visitor.enabled' => false]);
    $this->withHeader('User-Agent', DESKTOP_VISITOR_AGENT)->get(route('home'))->assertOk();
    $this->assertDatabaseCount('view_counts', 0);
    config(['visitor.enabled' => true]);
    ViewCount::creating(function (): void {
        throw new RuntimeException('Ziyaret kaydı deneme hatası');
    });
    try {
        $this->get(route('home'))->assertOk();
        $this->assertDatabaseCount('view_counts', 0);
    } finally {
        ViewCount::flushEventListeners();
        ViewCount::clearBootedModels();
    }
});

test('istatistik dönemi görüntülenme oturum ve ortalama süreyi doğru hesaplar', function () {
    $this->freezeTime();
    foreach ([['session-a', 100], ['session-a', 300], ['session-b', 200]] as [$visitor, $milliseconds]) {
        ViewCount::factory()->create(['extra_attributes' => ['visitor_hash' => hash('sha256', $visitor), 'device_type' => 'desktop', 'response_ms' => $milliseconds]]);
    }
    ViewCount::factory()->create(['created_at' => now()->subDays(90)]);
    ViewCount::factory()->create(['created_at' => now()->addDay()]);
    $analytics = app(VisitorAnalytics::class);
    expect($analytics->summary(7))->toBe(['views' => 3, 'sessions' => 2, 'response_ms' => 200.0]);
    $trend = $analytics->trend(7);
    expect($trend['labels'])->toHaveCount(7)->and($trend['views'])->toBe([0, 0, 0, 0, 0, 0, 3])
        ->and($trend['sessions'][6])->toBe(2)->and($trend['response_ms'][6])->toBe(200.0);
    expect(VisitorAnalytics::days(['invalid']))->toBe(30)->and(VisitorAnalytics::days('90'))->toBe(90);
});

test('popüler içerikler güncel adlarla ve silinen kayıtlar güvenle raporlanır', function () {
    $product = Product::factory()->create(['name' => 'Eski başlık']);
    ViewCount::factory()->for($product, 'visitable')->count(2)->create();
    $product->update(['name' => 'Yeni başlık']);
    $page = Page::factory()->create(['title' => 'Kurumsal sayfa']);
    ViewCount::factory()->for($page, 'visitable')->create(['extra_attributes' => ['device_type' => 'phone']]);
    $analytics = app(VisitorAnalytics::class);
    expect($analytics->popular('products', 7))->toBe(['labels' => ['Yeni başlık'], 'data' => [2]])
        ->and($analytics->popular('pages', 7))->toBe(['labels' => ['Kurumsal sayfa'], 'data' => [1]])
        ->and($analytics->distribution('device_type', 7))->toBe(['labels' => ['Masaüstü', 'Telefon'], 'data' => [2, 1]]);
    $product->forceDelete();
    expect($analytics->popular('products', 7)['labels'])->toBe(['Silinen kayıt #'.$product->id]);
});

test('istatistik grafikleri ayrı izin gerektirir', function (string $widget) {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('panel.access', 'web'));
    $this->actingAs($user);
    expect($widget::canView())->toBeFalse();
    Livewire::test($widget)->assertForbidden();
    $user->givePermissionTo(Permission::findOrCreate('analytics.view', 'web'));
    expect($widget::canView())->toBeTrue();
    Livewire::test($widget, ['pageFilters' => ['days' => 7]])->assertOk();
})->with([VisitTrendChart::class, PopularContentChart::class, DeviceDistributionChart::class, BrowserDistributionChart::class, ResponseTimeChart::class, VisitorStats::class]);

test('dashboard filtreleri ve grafik veri serileri gerçek kayıtları kullanır', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    ViewCount::factory()->create();
    Livewire::test(Dashboard::class)->assertOk()->assertSee('İstatistik dönemi');
    $component = Livewire::test(VisitTrendChart::class, ['pageFilters' => ['days' => 7]])->assertOk();
    ViewCount::factory()->create();
    $component->call('updateChartData')->assertDispatched('updateChartData', function (string $event, array $parameters): bool {
        return count($parameters['data']['labels']) === 7 && array_sum($parameters['data']['datasets'][0]['data']) === 2;
    });
    Livewire::test(PopularContentChart::class)->set('filter', 'invalid')->assertOk();
});

test('ürün kategori ve sayfa listelerinde ziyaret sayıları sıralanabilir', function (string $model, string $list) {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    $first = $model::factory()->create();
    $second = $model::factory()->create();
    ViewCount::factory()->for($second, 'visitable')->count(2)->create();
    $component = Livewire::test($list);
    $columns = $component->get('tableColumns');
    foreach ($columns as &$column) {
        if ($column['name'] === 'visit_logs_count') {
            $column['isToggled'] = true;
        }
    }
    unset($column);
    $component->call('applyTableColumnManager', $columns)->sortTable('visit_logs_count', 'desc')
        ->assertCanSeeTableRecords([$second, $first], inOrder: true)->assertTableColumnStateSet('visit_logs_count', 2, $second);
})->with([[Product::class, ListProducts::class], [Category::class, ListCategories::class], [Page::class, ListPages::class]]);

test('istatistik izni mevcut rollere kendiliğinden atanmaz', function () {
    $user = User::factory()->create();
    $this->seed(AnalyticsPermissionsSeeder::class);
    $this->seed(AnalyticsPermissionsSeeder::class);
    expect(Permission::where('name', 'analytics.view')->count())->toBe(1)->and($user->can('analytics.view'))->toBeFalse();
});
