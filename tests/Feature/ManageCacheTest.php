<?php

use App\Filament\Pages\ManageCache;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

test('önbellek ekranına yalnızca süper yönetici erişir', function () {
    $this->actingAs(User::factory()->create());
    Livewire::test(ManageCache::class)->assertForbidden();
});

test('süper yönetici ayar önbelleğini ve tüm önbellekleri temizleyebilir', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    foreach (array_intersect_key(ManageCache::OPERATIONS, array_flip(['settings', 'all'])) as [$label, $commands]) {
        foreach ($commands as $command) {
            Artisan::shouldReceive('call')->with($command, ['--no-interaction' => true])
                ->times(1)->andReturn(0);
        }
    }

    Livewire::test(ManageCache::class)->callAction(TestAction::make('clear_settings')->schemaComponent('settings', 'content'))->assertNotified('Önbellek temizlendi.');
    Livewire::test(ManageCache::class)->callAction(TestAction::make('clear_all')->schemaComponent('all', 'content'))->assertNotified('Önbellek temizlendi.');
});

test('başarısız komut kullanıcıya hata bildirir ve diğer temizleme adımları sürer', function () {
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate(User::SUPER_ADMIN, 'web')));
    Artisan::shouldReceive('call')->with('settings:clear-cache', ['--no-interaction' => true])->once()->andReturn(1);
    Artisan::shouldReceive('call')->with('settings:clear-discovered', ['--no-interaction' => true])->once()->andReturn(0);
    Livewire::test(ManageCache::class)->callAction(TestAction::make('clear_settings')->schemaComponent('settings', 'content'))->assertNotified('Bazı önbellekler temizlenemedi.');
});
