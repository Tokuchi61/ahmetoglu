<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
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

        return $schema->components([
            Section::make('Önbellek temizliği')
                ->description('Üstteki işlemlerden temizlenecek önbelleği seçin. Temizlenen veriler sonraki isteklerde yeniden oluşturulur.'),
        ]);
    }

    protected function getHeaderActions(): array
    {
        $actions = [];
        foreach (self::OPERATIONS as $key => [$label]) {
            $actions[] = $this->clearAction($key, $label);
        }
        $actions[] = $this->clearAction('all', 'Tüm önbellekleri temizle')->color('danger');

        return $actions;
    }

    private function clearAction(string $key, string $label): Action
    {
        return Action::make('clear_'.$key)->label($label)->icon(Heroicon::OutlinedArrowPath)
            ->requiresConfirmation()
            ->modalHeading($label.' önbelleği temizlensin mi?')
            ->modalSubmitActionLabel('Temizle')
            ->action(function () use ($key): void {
                abort_unless(static::canAccess(), 403);

                $operations = $key === 'all' ? self::OPERATIONS : [$key => self::OPERATIONS[$key]];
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
