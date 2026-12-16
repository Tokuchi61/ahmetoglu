<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\SettingsPage;
use Filament\Support\Components\Attributes\Exposed;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

abstract class SiteSettingsPage extends SettingsPage
{
    protected static string|UnitEnum|null $navigationGroup = 'Site Ayarları';

    /** @return array<string, string> */
    protected function getMessages(): array
    {
        return array_merge(parent::getMessages(), [
            'required' => ':attribute alanı zorunludur.',
            'max' => ':attribute izin verilen en uzun değeri aşıyor.',
            'email' => 'Geçerli bir e-posta adresi girin.',
            'url' => 'Geçerli bir bağlantı girin.',
            'boolean' => ':attribute doğru veya yanlış olmalıdır.',
            'date_format' => 'Saati SS:DD biçiminde girin.',
            'string' => ':attribute metin olmalıdır.',
        ]);
    }

    #[Unexposed]
    public static function canAccess(): bool
    {
        return Gate::allows('panel.access') && Gate::allows('settings.'.static::getSettings()::group().'.view');
    }

    #[Unexposed]
    public function canEdit(): bool
    {
        return static::canAccess() && Gate::allows('settings.'.static::getSettings()::group().'.update');
    }

    #[Exposed]
    public function save(): void
    {
        Gate::authorize('panel.access');
        Gate::authorize('settings.'.static::getSettings()::group().'.view');
        Gate::authorize('settings.'.static::getSettings()::group().'.update');

        parent::save();
    }

    #[Unexposed]
    public function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Ayarları kaydet');
    }

    #[Unexposed]
    public function getSavedNotificationTitle(): ?string
    {
        return 'Ayarlar başarıyla kaydedildi.';
    }
}
