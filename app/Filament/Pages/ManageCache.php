<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Throwable;
use UnitEnum;

class ManageCache extends Page
{
    public const OPERATIONS = [
        'settings' => ['Site ayarları', ['settings:clear-cache', 'settings:clear-discovered']],
        'application' => ['Uygulama ve katalog', ['cache:clear']],
        'permissions' => ['Rol ve yetkiler', ['permission:cache-reset']],
        'config' => ['Yapılandırma', ['config:clear']],
        'routes' => ['Rotalar', ['route:clear']],
        'views' => ['Derlenmiş görünümler', ['view:clear']],
        'events' => ['Olaylar', ['event:clear']],
        'filament' => ['Yönetim paneli bileşenleri', ['filament:clear-cached-components']],
        'icons' => ['İkonlar', ['icons:clear']],
        'compiled' => ['Derlenmiş servis ve paket bilgileri', ['clear-compiled']],
        'all' => ['Tüm önbellekler', ['optimize:clear']],
    ];

    private const DESCRIPTIONS = [
        'settings' => 'Site adı, iletişim, SEO ve diğer site ayarlarının saklanan değerlerini ve ayar sınıfı keşif listesini temizler.',
        'application' => 'Uygulamanın varsayılan önbelleğini temizler. Katalog toplamları, arama sonuçları ve SEO önbelleği yeniden hazırlanır.',
        'permissions' => 'Rol ve yetki eşleştirmelerinin önbelleğini temizler.',
        'config' => 'Derlenmiş yapılandırmayı kaldırır. Sonraki isteklerde config dosyaları ve .env değerleri yeniden okunur.',
        'routes' => 'Derlenmiş rota listesini temizler. Sayfa ve API adresleri rota dosyalarından yeniden yüklenir.',
        'views' => 'Blade görünümlerinin derlenmiş PHP dosyalarını temizler. Görünümler sonraki istekte yeniden derlenir.',
        'events' => 'Önbelleğe alınmış olay ve dinleyici eşleştirmelerini temizler.',
        'filament' => 'Filament sayfa, kaynak ve bileşen keşif önbelleğini temizler.',
        'icons' => 'Blade ikonlarının keşif listesini temizler.',
        'compiled' => 'bootstrap/cache içindeki derlenmiş servis ve paket manifestlerini kaldırır. Laravel bu dosyaları gerektiğinde yeniden oluşturur.',
        'all' => 'optimize:clear çalıştırır. Uygulama, yapılandırma, rota, görünüm, olay ve derlenmiş servis önbelleklerini, ayrıca paketlerin bu komuta eklediği temizlik adımlarını çalıştırır.',
    ];

    protected static ?string $title = 'Önbellek Yönetimi';

    protected static string|UnitEnum|null $navigationGroup = 'Yönetim';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?string $slug = 'cache';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->trashed() && $user->hasRole(User::SUPER_ADMIN, 'web');
    }

    #[Unexposed]
    public function content(Schema $schema): Schema
    {
        abort_unless(static::canAccess(), 403);

        $sections = [];
        foreach (self::OPERATIONS as $key => [$label, $commands]) {
            $sections[] = Section::make($label)->key($key)
                ->description(self::DESCRIPTIONS[$key])
                ->schema([Text::make(implode(' · ', array_map(fn (string $command): string => 'php artisan '.$command, $commands)))])
                ->footerActions([$this->clearAction($key, $label)->color($key === 'all' ? 'danger' : 'primary')])
                ->columnSpan($key === 'all' ? 'full' : 1);
        }

        return $schema->components([Grid::make(['default' => 1, 'lg' => 2])->schema($sections)]);
    }

    private function clearAction(string $key, string $label): Action
    {
        return Action::make('clear_'.$key)->label($key === 'all' ? 'Tümünü temizle' : 'Temizle')->icon(Heroicon::OutlinedArrowPath)
            ->requiresConfirmation()
            ->modalHeading($label.' önbelleği temizlensin mi?')
            ->modalSubmitActionLabel('Temizle')
            ->action(function () use ($key): void {
                abort_unless(static::canAccess(), 403);

                $operations = [$key => self::OPERATIONS[$key]];
                $failed = [];
                foreach ($operations as [$name, $commands]) {
                    foreach ($commands as $command) {
                        try {
                            if (Artisan::call($command, ['--no-interaction' => true]) !== 0) {
                                $failed[] = $name;
                            }
                        } catch (Throwable $error) {
                            report($error);
                            $failed[] = $name;
                        }
                    }
                }

                if ($failed !== []) {
                    Notification::make()->title('Bazı önbellekler temizlenemedi.')
                        ->body(implode(', ', array_unique($failed)).'. Sunucu yazma izinlerini ve uygulama günlüğünü kontrol edin.')
                        ->danger()->send();

                    return;
                }

                Notification::make()->title('Önbellek temizlendi.')->body('Güncel değerleri görmek için sayfayı yenileyin.')->success()->send();
            });
    }
}
