<?php

namespace App\Filament\Pages;

use App\Settings\SocialMediaSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSocialMediaSettings extends SiteSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string $settings = SocialMediaSettings::class;

    protected static ?string $title = 'Sosyal Medya Ayarları';

    protected static ?string $slug = 'settings/social-media';

    protected static ?int $navigationSort = 4;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->platformSection('facebook', 'Facebook', 'facebook\.com|fb\.com'),
                $this->platformSection('instagram', 'Instagram', 'instagram\.com'),
                $this->platformSection('youtube', 'YouTube', 'youtube\.com|youtu\.be'),
                $this->platformSection('x', 'X (Twitter)', 'x\.com|twitter\.com'),
            ]);
    }

    protected function platformSection(string $platform, string $label, string $hosts): Section
    {
        return Section::make($label)->schema([
            Toggle::make($platform.'_active')->label('Aktif')->required()->live(),
            TextInput::make($platform.'_url')->rule('string')->label($label.' bağlantısı')->url()->maxLength(2048)
                ->regex('/\Ahttps:\/\/(?:www\.)?(?:'.$hosts.')(?:\/[^\s]*)?\z/iD')
                ->required(fn (Get $get): bool => (bool) $get($platform.'_active'))
                ->validationMessages(['regex' => 'İlgili platforma ait, https:// ile başlayan geçerli bir bağlantı girin.']),
        ]);
    }
}
