<?php

namespace App\Filament\Pages;

use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageGeneralSettings extends SiteSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string $settings = GeneralSettings::class;

    protected static ?string $title = 'Genel Ayarlar';

    protected static ?string $slug = 'settings/general';

    protected static ?int $navigationSort = 1;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('site_name')->rule('string')->label('Site adı')->required()->maxLength(255),
                TextInput::make('company_legal_name')->rule('string')->label('Şirketin ticari unvanı')->maxLength(255),
                TextInput::make('site_slogan')->rule('string')->label('Site sloganı')->maxLength(255),
                Textarea::make('company_description')->rule('string')->label('Kısa şirket açıklaması')->maxLength(1000)->rows(4),
                TextInput::make('copyright_text')->rule('string')->label('Telif hakkı metni')->maxLength(255),
                Toggle::make('maintenance_mode')->label('Herkese açık site bakım modunda')->required()
                    ->helperText('Ziyaretçilere 503 yanıtı verilir. Yönetim paneli erişimi devam eder.'),
            ]);
    }
}
