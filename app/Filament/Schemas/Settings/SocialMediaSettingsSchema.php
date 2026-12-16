<?php

namespace App\Filament\Schemas\Settings;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

class SocialMediaSettingsSchema
{
    /** @return array<Component> */
    public static function components(): array
    {
        return [
            Grid::make(['default' => 1, 'md' => 2])->schema([
                self::platformSection('facebook', 'Facebook', 'facebook\.com|fb\.com'),
                self::platformSection('instagram', 'Instagram', 'instagram\.com'),
                self::platformSection('youtube', 'YouTube', 'youtube\.com|youtu\.be'),
                self::platformSection('x', 'X (Twitter)', 'x\.com|twitter\.com'),
            ]),
        ];
    }

    protected static function platformSection(string $platform, string $label, string $hosts): Section
    {
        return Section::make($label)->icon($platform === 'youtube' ? Heroicon::OutlinedPlayCircle : Heroicon::OutlinedShare)
            ->description($label.' profil bağlantısı ve yayın durumu.')->compact()->schema([
                Toggle::make($platform.'_active')->label('Bağlantıyı sitede göster')->required()->live(),
                TextInput::make($platform.'_url')->rule('string')->label($label.' bağlantısı')->url()->maxLength(2048)
                    ->regex('/\Ahttps:\/\/(?:www\.)?(?:'.$hosts.')(?:\/[^\s]*)?\z/iD')
                    ->required(fn (Get $get): bool => (bool) $get($platform.'_active'))
                    ->validationMessages(['regex' => 'İlgili platforma ait, https:// ile başlayan geçerli bir bağlantı girin.']),
            ]);
    }
}
