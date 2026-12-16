<?php

namespace App\Filament\Schemas\Settings;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class SeoSettingsSchema
{
    /** @return array<Component> */
    public static function components(): array
    {
        return [
            Section::make('Arama sonucu bilgileri')->icon(Heroicon::OutlinedMagnifyingGlass)->compact()
                ->description('Sayfalarda özel SEO bilgisi bulunmadığında kullanılacak varsayılan metinler.')
                ->columns(['default' => 1, 'md' => 3])->schema([
                    TextInput::make('meta_title')->rule('string')->label('Varsayılan meta başlığı')->maxLength(255)->columnSpan(['md' => 2]),
                    TextInput::make('title_suffix')->rule('string')->label('Başlık son eki')->maxLength(100),
                    Textarea::make('meta_description')->rule('string')->label('Varsayılan meta açıklaması')->maxLength(500)->rows(3)->columnSpanFull(),
                ]),
            Grid::make(['default' => 1, 'lg' => 2])->schema([
                Section::make('İndeksleme')->icon(Heroicon::OutlinedGlobeAlt)->compact()
                    ->description('Arama motorlarının herkese açık sayfaları indekslemesini yönetin.')->schema([
                        Toggle::make('indexing_enabled')->label('İndekslemeye izin ver')->required()->inline(false)
                            ->helperText('Kapalıyken arama motorlarına herkese açık sayfaları indekslememeleri bildirilir.'),
                    ]),
                Section::make('Site doğrulaması')->icon(Heroicon::OutlinedShieldCheck)->compact()
                    ->description('Arama motoru yönetim araçlarının verdiği doğrulama değerleri.')->schema([
                        self::verificationInput('google_verification_code', 'Google Search Console doğrulama kodu'),
                        self::verificationInput('bing_verification_code', 'Bing Webmaster doğrulama kodu'),
                    ]),
            ]),
        ];
    }

    protected static function verificationInput(string $field, string $label): TextInput
    {
        return TextInput::make($field)->rule('string')->label($label)->maxLength(255)->regex('/\A[A-Za-z0-9_-]+\z/D')
            ->helperText('Yalnızca doğrulama değerini girin; HTML meta etiketi eklemeyin.')
            ->validationMessages(['regex' => 'Doğrulama kodu yalnızca harf, rakam, tire ve alt çizgi içerebilir.']);
    }
}
