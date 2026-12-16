<?php

namespace App\Filament\Pages;

use App\Settings\SeoSettings;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSeoSettings extends SiteSettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string $settings = SeoSettings::class;

    protected static ?string $title = 'SEO Ayarları';

    protected static ?string $slug = 'settings/seo';

    protected static ?int $navigationSort = 5;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('meta_title')->rule('string')->label('Varsayılan meta başlığı')->maxLength(255),
                Textarea::make('meta_description')->rule('string')->label('Varsayılan meta açıklaması')->maxLength(500)->rows(3),
                TextInput::make('title_suffix')->rule('string')->label('Meta başlığı son eki')->maxLength(100),
                Toggle::make('indexing_enabled')->label('Arama motorlarının indekslemesine izin ver')->required()
                    ->helperText('Kapalıyken herkese açık sayfalara X-Robots-Tag: noindex, nofollow başlığı eklenir.'),
                $this->verificationInput('google_verification_code', 'Google Search Console doğrulama kodu'),
                $this->verificationInput('bing_verification_code', 'Bing Webmaster doğrulama kodu'),
            ]);
    }

    protected function verificationInput(string $field, string $label): TextInput
    {
        return TextInput::make($field)->rule('string')->label($label)->maxLength(255)->regex('/\A[A-Za-z0-9_-]+\z/D')
            ->helperText('Yalnızca doğrulama değerini girin; HTML meta etiketi eklemeyin.')
            ->validationMessages(['regex' => 'Doğrulama kodu yalnızca harf, rakam, tire ve alt çizgi içerebilir.']);
    }
}
